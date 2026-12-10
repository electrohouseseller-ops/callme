<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CallAttempt;
use App\Models\Order;
use App\Models\OrderNote;
use App\Models\ProductOffer;
use App\Models\ProductUpsell;
use App\Models\Setting;
use App\Services\OrderNoteBuilder;
use App\Services\OrderWorkflow;
use App\Services\PhoneNormalizer;
use App\Services\WhatsappMessage;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class QueueController extends Controller
{
    private function queueQuery(Request $request)
    {
        $direction = Setting::get('queue_sort') === 'newest' ? 'desc' : 'asc';

        return Order::inQueue()->visibleTo($request->user())
            ->with(['items.product', 'store', 'locker', 'assignee'])
            ->orderByRaw("CASE WHEN status = 'call_back_later' THEN 0 ELSE 1 END")
            ->orderBy('created_at', $direction)->orderBy('id', $direction);
    }

    public function index(Request $request)
    {
        $orders = $this->queueQuery($request)->limit(200)->get();

        return view('queue.index', ['orders' => $orders, 'pollSeconds' => (int) Setting::get('poll_seconds', 15)]);
    }

    /** Polled by the queue page: returns fresh cards and the newest order id (for the sound + badge). */
    public function feed(Request $request)
    {
        $orders = $this->queueQuery($request)->limit(200)->get();

        return response()->json([
            'count' => $orders->count(),
            'max_id' => (int) Order::inQueue()->visibleTo($request->user())->max('id'),
            'html' => view('queue._cards', ['orders' => $orders])->render(),
        ]);
    }

    /** Opens the next order nobody else is working on. */
    public function next(Request $request)
    {
        $user = $request->user();
        $order = $this->queueQuery($request)->get()->first(fn ($o) => ! $o->isLockedFor($user));

        return $order ? redirect()->route('orders.show', $order) : redirect()->route('queue')->with('status', __('The queue is empty.'));
    }

    private function authorizeOrder(Request $request, Order $order): void
    {
        $user = $request->user();
        if ($user->isManager()) {
            return;
        }
        abort_unless($user->isAgent() && (! $order->assigned_to || $order->assigned_to === $user->id) && ! $order->is_fake, 403);
    }

    private function ensureNotLockedByOther(Request $request, Order $order): void
    {
        if ($order->isLockedFor($request->user())) {
            throw ValidationException::withMessages(['order' => __('Another agent is working on this order.')]);
        }
    }

    public function show(Request $request, Order $order)
    {
        $this->authorizeOrder($request, $order);
        $user = $request->user();
        $lockedByOther = ! OrderWorkflow::lock($order, $user);
        if (! $lockedByOther && ! $request->session()->has("opened.$order->id")) {
            $request->session()->put("opened.$order->id", now()->timestamp);
        }
        $order->load(['items.product.offers', 'items.product.upsells', 'store', 'notes.user', 'history.user', 'locker', 'duplicateOf']);
        $main = $order->mainItem();

        return view('orders.show', [
            'order' => $order,
            'lockedByOther' => $lockedByOther,
            'whatsappText' => WhatsappMessage::render($order),
            'offers' => $main?->product?->offers ?? collect(),
            'upsells' => $main?->product?->upsells ?? collect(),
            'cancelReasons' => (array) Setting::get('cancel_reasons'),
            'previousOrders' => Order::where('phone', $order->phone)->where('id', '!=', $order->id)->latest()->limit(5)->get(),
        ]);
    }

    public function action(Request $request, Order $order)
    {
        $this->authorizeOrder($request, $order);
        $this->ensureNotLockedByOther($request, $order);
        $data = $request->validate([
            'action' => ['required', Rule::in(OrderWorkflow::AGENT_ACTIONS)],
            'callback_at' => ['required_if:action,call_back_later', 'nullable', 'date', 'after:now'],
            'cancel_reason' => ['required_if:action,cancelled', 'nullable', Rule::in((array) Setting::get('cancel_reasons'))],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);
        $opened = $request->session()->pull("opened.$order->id");
        $seconds = $opened ? now()->timestamp - (int) $opened : null;

        OrderWorkflow::apply($order, $request->user(), $data['action'], $data, $seconds);

        if ($request->boolean('open_next')) {
            return redirect()->route('queue.next')->with('status', __('Saved: :status', ['status' => \App\Models\OrderStatus::label($order->status)]));
        }

        return redirect()->route('queue')->with('status', __('Saved: :status', ['status' => \App\Models\OrderStatus::label($order->status)]));
    }

    public function updateDetails(Request $request, Order $order)
    {
        $this->authorizeOrder($request, $order);
        $this->ensureNotLockedByOther($request, $order);
        $data = $request->validate([
            'customer_name' => 'required|string|max:255',
            'phone' => 'required|string|max:30',
            'city' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:1000',
            'note' => 'nullable|string|max:1000',
            'items' => 'array',
            'items.*.offer_id' => 'nullable|integer',
            'upsell_ids' => 'array',
            'upsell_ids.*' => 'integer',
        ]);
        $phone = PhoneNormalizer::normalize($data['phone']);
        if (! $phone) {
            throw ValidationException::withMessages(['phone' => __('This phone number is not valid.')]);
        }

        $order->load('items.product');
        $old = $order->only(['customer_name', 'phone', 'city', 'address', 'total_price', 'note']);
        $oldNote = $order->note;

        // Offers of the main products
        foreach ($order->items->where('is_upsell', false) as $item) {
            $offerId = $data['items'][$item->id]['offer_id'] ?? null;
            if ($offerId && $item->product_id && $offer = ProductOffer::where('product_id', $item->product_id)->find($offerId)) {
                $item->update(['offer_id' => $offer->id, 'qty_paid' => $offer->qty_paid, 'qty_free' => $offer->qty_free, 'price' => $offer->price]);
            }
        }
        // Add-ons: keep exactly the ticked ones that belong to the order's products
        $productIds = $order->items->where('is_upsell', false)->pluck('product_id')->filter();
        $wanted = ProductUpsell::whereIn('product_id', $productIds)->whereIn('id', $data['upsell_ids'] ?? [])->get();
        $order->items()->where('is_upsell', true)->whereNotIn('upsell_id', $wanted->pluck('id'))->delete();
        $existing = $order->items()->where('is_upsell', true)->pluck('upsell_id')->all();
        foreach ($wanted as $u) {
            if (! in_array($u->id, $existing)) {
                $order->items()->create(['product_id' => $u->upsell_product_id ?? $u->product_id, 'upsell_id' => $u->id,
                    'name' => $u->name, 'qty_paid' => 1, 'price' => $u->price, 'is_upsell' => true]);
            }
        }

        $order->fill([
            'customer_name' => $data['customer_name'], 'phone' => $phone,
            'city' => $data['city'] ?? null, 'address' => $data['address'] ?? null,
        ]);
        $order->load('items.product');
        $order->total_price = $order->items->sum(fn ($i) => (float) $i->price);
        $submittedNote = trim((string) ($data['note'] ?? ''));
        // Rebuild the note unless the agent wrote their own.
        $order->note = ($submittedNote === '' || $submittedNote === trim((string) $oldNote)) ? OrderNoteBuilder::build($order) : $submittedNote;
        $order->save();

        ActivityLog::record('order.details', $order, $old, $order->only(array_keys($old)));

        return redirect()->route('orders.show', $order)->with('status', __('Order updated.'));
    }

    public function addNote(Request $request, Order $order)
    {
        $this->authorizeOrder($request, $order);
        $data = $request->validate(['body' => 'required|string|max:1000']);
        $note = OrderNote::create(['order_id' => $order->id, 'user_id' => $request->user()->id, 'body' => $data['body']]);
        ActivityLog::record('order.note', $order, null, ['note' => $note->body]);

        return redirect()->route('orders.show', $order);
    }

    public function whatsapp(Request $request, Order $order)
    {
        $this->authorizeOrder($request, $order);
        $order->load('items.product', 'store');
        CallAttempt::create(['order_id' => $order->id, 'user_id' => $request->user()->id, 'channel' => 'whatsapp', 'created_at' => now()]);

        return redirect()->away(WhatsappMessage::link($order));
    }

    public function release(Request $request, Order $order)
    {
        OrderWorkflow::unlock($order, $request->user());

        return redirect()->route('queue');
    }
}
