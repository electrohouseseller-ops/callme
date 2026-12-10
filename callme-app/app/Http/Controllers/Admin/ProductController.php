<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\WhatsappTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index()
    {
        return view('admin.products.index', ['products' => Product::withCount('offers')->orderBy('priority')->orderBy('id')->get()]);
    }

    public function create()
    {
        return view('admin.products.form', ['product' => new Product(['color' => '#3b82f6', 'priority' => 100, 'is_active' => true]),
            'products' => Product::orderBy('internal_name')->get()]);
    }

    public function edit(Product $product)
    {
        $product->load('offers', 'upsells', 'whatsappTemplate');

        return view('admin.products.form', ['product' => $product, 'products' => Product::where('id', '!=', $product->id)->orderBy('internal_name')->get()]);
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        return $request->validate([
            'internal_name' => 'required|string|max:255',
            'display_name' => 'required|string|max:255',
            'sku' => ['nullable', 'string', 'max:100', Rule::unique('products', 'sku')->ignore($product?->id)],
            'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'unit_cost' => 'nullable|numeric|min:0',
            'weight' => 'nullable|numeric|min:0',
            'default_provider' => 'nullable|string|max:100',
            'priority' => 'nullable|integer|min:0|max:100000',
            'is_active' => 'boolean',
            'whatsapp_template' => 'nullable|string|max:2000',
            'offers' => 'array',
            'offers.*.id' => 'nullable|integer',
            'offers.*.qty_paid' => 'required|integer|min:1|max:1000',
            'offers.*.qty_free' => 'nullable|integer|min:0|max:1000',
            'offers.*.price' => 'required|numeric|min:0',
            'upsells' => 'array',
            'upsells.*.id' => 'nullable|integer',
            'upsells.*.name' => 'required|string|max:255',
            'upsells.*.price' => 'required|numeric|min:0',
            'upsells.*.upsell_product_id' => 'nullable|exists:products,id',
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $product = DB::transaction(function () use ($data, $request) {
            $product = Product::create($this->productFields($data, $request));
            $this->syncChildren($product, $data);

            return $product;
        });
        ActivityLog::record('product.created', $product, null, $product->makeVisible('unit_cost')->toArray());

        return redirect()->route('admin.products.index')->with('status', __('Product saved.'));
    }

    public function update(Request $request, Product $product)
    {
        $data = $this->validated($request, $product);
        $old = $product->makeVisible('unit_cost')->toArray();
        DB::transaction(function () use ($product, $data, $request) {
            $product->update($this->productFields($data, $request));
            $this->syncChildren($product, $data);
        });
        ActivityLog::record('product.updated', $product, $old, $product->fresh()->makeVisible('unit_cost')->toArray());

        return redirect()->route('admin.products.index')->with('status', __('Product saved.'));
    }

    public function destroy(Product $product)
    {
        // Products used by orders are kept and switched off, so order history stays intact.
        $product->update(['is_active' => false]);
        ActivityLog::record('product.deactivated', $product);

        return redirect()->route('admin.products.index')->with('status', __('Product deactivated.'));
    }

    private function productFields(array $data, Request $request): array
    {
        return [
            'internal_name' => $data['internal_name'],
            'display_name' => $data['display_name'],
            'sku' => $data['sku'] ?: null,
            'color' => $data['color'],
            'unit_cost' => $data['unit_cost'] ?? 0,
            'weight' => $data['weight'] ?? null,
            'default_provider' => $data['default_provider'] ?? null,
            'priority' => $data['priority'] ?? 100,
            'is_active' => $request->boolean('is_active'),
        ];
    }

    private function syncChildren(Product $product, array $data): void
    {
        $keep = [];
        foreach (array_values($data['offers'] ?? []) as $i => $row) {
            $fields = ['qty_paid' => $row['qty_paid'], 'qty_free' => $row['qty_free'] ?? 0, 'price' => $row['price'], 'sort' => $i];
            $offer = ! empty($row['id']) ? $product->offers()->find($row['id']) : null;
            $offer ? $offer->update($fields) : $offer = $product->offers()->create($fields);
            $keep[] = $offer->id;
        }
        $product->offers()->whereNotIn('id', $keep)->delete();

        $keep = [];
        foreach ($data['upsells'] ?? [] as $row) {
            $fields = ['name' => $row['name'], 'price' => $row['price'], 'upsell_product_id' => $row['upsell_product_id'] ?? null];
            $upsell = ! empty($row['id']) ? $product->upsells()->find($row['id']) : null;
            $upsell ? $upsell->update($fields) : $upsell = $product->upsells()->create($fields);
            $keep[] = $upsell->id;
        }
        $product->upsells()->whereNotIn('id', $keep)->delete();

        if (filled($data['whatsapp_template'] ?? null)) {
            WhatsappTemplate::updateOrCreate(['product_id' => $product->id], ['body' => $data['whatsapp_template']]);
        } else {
            WhatsappTemplate::where('product_id', $product->id)->delete();
        }
    }
}
