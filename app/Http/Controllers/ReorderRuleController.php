<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ReorderRule;
use App\Models\Warehouse;
use App\Services\ReorderService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReorderRuleController extends Controller
{
    public function __construct(
        protected ReorderService $reorderService
    ) {}

    public function index(Request $request): View
    {
        $query = ReorderRule::with(['product.unitOfMeasure', 'warehouse'])->latest();

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->whereHas('product', fn ($pq) => $pq->where('sku', 'like', "%{$s}%")->orWhere('name', 'like', "%{$s}%"));
        }

        $rules = $query->paginate(15)->withQueryString();
        $products = Product::where('is_active', true)->orderBy('sku')->get();
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();
        $alerts = $this->reorderService->getLowStockAlerts();

        return view('inventory.reorder-rules.index', compact('rules', 'products', 'warehouses', 'alerts'));
    }

    public function storeOrUpdate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'reorder_point' => ['required', 'numeric', 'min:0'],
            'reorder_quantity' => ['required', 'numeric', 'min:0'],
        ]);

        $validated['is_auto_reorder_enabled'] = $request->has('is_auto_reorder_enabled');

        $rule = ReorderRule::updateOrCreate(
            [
                'product_id' => $validated['product_id'],
                'warehouse_id' => $validated['warehouse_id'],
            ],
            $validated
        );

        return back()->with('success', "Reorder threshold saved for [{$rule->product->sku}] in [{$rule->warehouse->code}].");
    }

    public function destroy(int $id): RedirectResponse
    {
        $rule = ReorderRule::findOrFail($id);
        $rule->delete();

        return back()->with('success', 'Reorder rule removed.');
    }
}
