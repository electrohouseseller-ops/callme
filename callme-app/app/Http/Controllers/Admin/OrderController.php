<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Services\OrderIntakeService;
use App\Services\OrderWorkflow;
use App\Services\PhoneNormalizer;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public const TABS = ['all', 'queue', 'confirmed', 'cancelled', 'no_answer', 'fake', 'duplicate'];

    public function index(Request $request)
    {
        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'all';
        $q = Order::with(['items.product', 'store', 'assignee'])->latest('id');

        match ($tab) {
            'queue' => $q->inQueue(),
            'confirmed' => $q->where('status', 'confirmed'),
            'cancelled' => $q->where('status', 'cancelled'),
            'no_answer' => $q->where('status', 'no_answer_final'),
            'fake' => $q->where('is_fake', true),
            'duplicate' => $q->where('status', 'duplicate'),
            default => null,
        };
        if ($s = trim((string) $request->query('search'))) {
            $q->where(fn ($w) => $w->where('reference', 'like', "%$s%")->orWhere('phone', 'like', '%'.ltrim(preg_replace('/\D/', '', $s), '0').'%')
                ->orWhere('customer_name', 'like', "%$s%"));
        }
        if ($store = $request->query('store_id')) {
            $q->where('store_id', $store);
        }
        if ($source = $request->query('source')) {
            $q->where('source', $source);
        }
        if ($status = $request->query('status')) {
            $q->where('status', $status);
        }

        return view('admin.orders.index', [
            'orders' => $q->paginate(50)->withQueryString(),
            'tab' => $tab,
            'stores' => Store::orderBy('name')->get(),
            'agents' => User::where('role', 'agent')->where('is_active', true)->orderBy('name')->get(),
            'fakeCount' => Order::where('is_fake', true)->count(),
        ]);
    }

    public function create()
    {
        return view('admin.orders.create', [
            'stores' => Store::where('is_active', true)->orderBy('name')->get(),
            'products' => Product::where('is_active', true)->with('offers', 'upsells')->orderBy('priority')->get(),
        ]);
    }

    public function store(Request $request, OrderIntakeService $intake)
    {
        $data = $request->validate([
            'store_id' => 'nullable|exists:stores,id',
            'customer_name' => 'required|string|max:255',
            'phone' => 'required|string|max:40',
            'city' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:1000',
            'customer_note' => 'nullable|string|max:1000',
            'product_id' => 'required|exists:products,id',
            'offer_id' => 'nullable|integer',
            'upsell_ids' => 'nullable|array',
            'upsell_ids.*' => 'integer',
            'source' => ['nullable', Rule::in(array_keys(Order::SOURCES))],
        ]);
        if (! PhoneNormalizer::normalize($data['phone'])) {
            throw ValidationException::withMessages(['phone' => __('This phone number is not valid.')]);
        }
        $data['items'] = [['product_id' => $data['product_id'], 'offer_id' => $data['offer_id'] ?? null]];
        if (! empty($data['source']) && $data['source'] !== 'other') {
            $data['utm_source'] = $data['source'];
        }

        $order = $intake->create($data, isset($data['store_id']) ? Store::find($data['store_id']) : null,
            ['via' => 'manual', 'user_id' => $request->user()->id]);

        return redirect()->route('admin.orders.index')->with('status', __('Order :ref created.', ['ref' => $order->reference]));
    }

    public function restore(Request $request, Order $order)
    {
        OrderWorkflow::restoreToQueue($order, $request->user());

        return back()->with('status', __('Order moved back to the queue.'));
    }

    public function setStatus(Request $request, Order $order)
    {
        $statuses = array_keys(OrderStatus::map());
        $data = $request->validate(['status' => ['required', Rule::in($statuses)], 'comment' => 'nullable|string|max:255']);
        OrderWorkflow::setStatus($order, $request->user(), $data['status'], $data['comment'] ?? null);

        return back()->with('status', __('Status changed.'));
    }

    public function assign(Request $request, Order $order)
    {
        $data = $request->validate(['assigned_to' => ['nullable', Rule::exists('users', 'id')->where('role', 'agent')]]);
        $old = $order->assigned_to;
        $order->forceFill(['assigned_to' => $data['assigned_to'] ?? null])->save();
        ActivityLog::record('order.assign', $order, ['assigned_to' => $old], ['assigned_to' => $order->assigned_to]);

        return back()->with('status', __('Order assigned.'));
    }
}
