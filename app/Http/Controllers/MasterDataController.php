<?php

namespace App\Http\Controllers;

use App\Enums\PartnerType;
use App\Enums\ProductType;
use App\Models\Lead;
use App\Models\Partner;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\TaxRate;
use App\Models\UnitOfMeasure;
use App\Models\WarehouseLocation;
use App\Models\WarrantyPlan;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MasterDataController extends Controller
{
    // =========================================================================
    // 1. PRODUCTS CATALOGUE
    // =========================================================================

    public function productsIndex(Request $request): View
    {
        $query = Product::with(['unitOfMeasure', 'defaultWarrantyPlan', 'taxRate'])->latest();

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('sku', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $products = $query->paginate(15)->withQueryString();
        $productTypes = ProductType::cases();

        return view('master-data.products.index', compact('products', 'productTypes'));
    }

    public function productsCreate(): View
    {
        abort_unless(auth()->user()->can('master_data.products.manage') || auth()->user()->isAdmin(), 403, 'Unauthorized to manage products.');

        $uoms = UnitOfMeasure::orderBy('name')->get();
        $productTypes = ProductType::cases();
        $warrantyPlans = WarrantyPlan::where('is_active', true)->orderBy('duration_months')->get();
        $warehouseLocations = WarehouseLocation::with('warehouse')->where('is_active', true)->orderBy('code')->get();
        $taxRates = TaxRate::where('is_active', true)->orderBy('rate')->get();

        return view('master-data.products.create', compact('uoms', 'productTypes', 'warrantyPlans', 'warehouseLocations', 'taxRates'));
    }

    public function productsStore(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->can('master_data.products.manage') || auth()->user()->isAdmin(), 403, 'Unauthorized to manage products.');

        $validated = $request->validate([
            'sku' => ['required', 'string', 'max:64', 'unique:products,sku'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:raw_material,consumable,subassembly,finished_goods'],
            'unit_of_measure_id' => ['required', 'exists:units_of_measure,id'],
            'warranty_plan_id' => ['nullable', 'exists:warranty_plans,id'],
            'default_warehouse_location_id' => ['nullable', 'exists:warehouse_locations,id'],
            'hsn_code' => ['nullable', 'string', 'max:10'],
            'tax_rate_id' => ['nullable', 'exists:tax_rates,id'],
            'standard_cost' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['boolean'],
        ]);

        $validated['is_active'] = $request->has('is_active');
        $validated['selling_price'] = $validated['selling_price'] ?? 0.0000;

        Product::create($validated);

        return redirect()->route('master-data.products.index')
            ->with('success', "Item [{$validated['sku']}] added to master catalogue.");
    }

    public function productsEdit(int $id): View
    {
        abort_unless(auth()->user()->can('master_data.products.manage') || auth()->user()->isAdmin(), 403, 'Unauthorized to manage products.');

        $product = Product::findOrFail($id);
        $uoms = UnitOfMeasure::orderBy('name')->get();
        $productTypes = ProductType::cases();
        $warrantyPlans = WarrantyPlan::where('is_active', true)->orderBy('duration_months')->get();
        $warehouseLocations = WarehouseLocation::with('warehouse')->where('is_active', true)->orderBy('code')->get();
        $taxRates = TaxRate::where('is_active', true)->orderBy('rate')->get();

        return view('master-data.products.edit', compact('product', 'uoms', 'productTypes', 'warrantyPlans', 'warehouseLocations', 'taxRates'));
    }

    public function productsUpdate(Request $request, int $id): RedirectResponse
    {
        abort_unless(auth()->user()->can('master_data.products.manage') || auth()->user()->isAdmin(), 403, 'Unauthorized to manage products.');

        $product = Product::findOrFail($id);

        $validated = $request->validate([
            'sku' => ['required', 'string', 'max:64', "unique:products,sku,{$product->id}"],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:raw_material,consumable,subassembly,finished_goods'],
            'unit_of_measure_id' => ['required', 'exists:units_of_measure,id'],
            'warranty_plan_id' => ['nullable', 'exists:warranty_plans,id'],
            'default_warehouse_location_id' => ['nullable', 'exists:warehouse_locations,id'],
            'hsn_code' => ['nullable', 'string', 'max:10'],
            'tax_rate_id' => ['nullable', 'exists:tax_rates,id'],
            'standard_cost' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $validated['is_active'] = $request->has('is_active');
        $validated['selling_price'] = $validated['selling_price'] ?? 0.0000;

        $product->update($validated);

        return redirect()->route('master-data.products.index')
            ->with('success', "Item [{$product->sku}] updated successfully.");
    }

    // =========================================================================
    // 2. UNITS OF MEASURE (UOM)
    // =========================================================================

    public function uomsIndex(Request $request): View
    {
        $query = UnitOfMeasure::withCount('products')->orderBy('name');

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('code', 'like', "%{$s}%")
                    ->orWhere('name', 'like', "%{$s}%")
                    ->orWhere('symbol', 'like', "%{$s}%");
            });
        }

        $uoms = $query->paginate(15)->withQueryString();

        return view('master-data.uoms.index', compact('uoms'));
    }

    public function uomsStore(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->can('master_data.products.manage') || auth()->user()->isAdmin(), 403, 'Unauthorized to manage products.');

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:16', 'unique:units_of_measure,code'],
            'name' => ['required', 'string', 'max:64'],
            'symbol' => ['required', 'string', 'max:8'],
        ]);

        $validated['code'] = strtoupper($validated['code']);

        UnitOfMeasure::create($validated);

        return back()->with('success', "Unit of Measure [{$validated['code']}] registered.");
    }

    public function uomsDestroy(int $id): RedirectResponse
    {
        abort_unless(auth()->user()->can('master_data.products.manage') || auth()->user()->isAdmin(), 403, 'Unauthorized to manage products.');

        $uom = UnitOfMeasure::withCount('products')->findOrFail($id);

        if ($uom->products_count > 0) {
            return back()->with('error', "Cannot delete UOM [{$uom->code}]: {$uom->products_count} products are currently bound to this unit.");
        }

        $uom->delete();

        return back()->with('success', "Unit of Measure [{$uom->code}] removed.");
    }

    // =========================================================================
    // 3. PARTNERS (CUSTOMERS & SUPPLIERS)
    // =========================================================================

    public function partnersIndex(Request $request): View
    {
        $query = Partner::latest();

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('partner_number', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('tax_id', 'like', "%{$search}%");
            });
        }

        $partners = $query->paginate(15)->withQueryString();
        $partnerTypes = PartnerType::cases();

        return view('master-data.partners.index', compact('partners', 'partnerTypes'));
    }

    public function partnersCreate(): View
    {
        abort_unless(auth()->user()->can('master_data.partners.manage') || auth()->user()->isAdmin(), 403, 'Unauthorized to manage partners.');

        $partnerTypes = PartnerType::cases();

        return view('master-data.partners.create', compact('partnerTypes'));
    }

    public function partnersStore(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->can('master_data.partners.manage') || auth()->user()->isAdmin(), 403, 'Unauthorized to manage partners.');

        $validated = $request->validate([
            'partner_number' => ['required', 'string', 'max:64', 'unique:partners,partner_number'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:customer,supplier,both'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'tax_id' => ['nullable', 'string', 'max:64'],
            'address' => ['nullable', 'string', 'max:500'],
        ]);

        $validated['is_active'] = $request->has('is_active');

        Partner::create($validated);

        return redirect()->route('master-data.partners.index')
            ->with('success', "Partner [{$validated['name']}] created.");
    }

    public function partnersShow(int $id): View
    {
        $partner = Partner::findOrFail($id);

        // Fetch CRM Inquiries & Deals linked to this partner directly or via converted_partner_id
        $crmDeals = $partner->crmDealsQuery()
            ->with(['assignedTo', 'convertedSalesOrder'])
            ->latest()
            ->get();

        // Calculate CRM deal metrics
        $openDeals = $crmDeals->filter(fn($l) => !in_array($l->status->value ?? (string) $l->status, ['won', 'lost']));
        $openPipelineValue = $openDeals->sum('estimated_value');
        $wonDeals = $crmDeals->filter(fn($l) => ($l->status->value ?? (string) $l->status) === 'won');
        $wonRevenue = $wonDeals->sum('estimated_value');
        $conversionRate = $crmDeals->count() > 0 ? round(($wonDeals->count() / $crmDeals->count()) * 100, 1) : 0;

        // Fetch Recent Sales Orders
        $salesOrders = SalesOrder::with(['items.product'])
            ->where('customer_id', $partner->id)
            ->latest()
            ->take(10)
            ->get();

        return view('master-data.partners.show', compact(
            'partner',
            'crmDeals',
            'openDeals',
            'openPipelineValue',
            'wonDeals',
            'wonRevenue',
            'conversionRate',
            'salesOrders'
        ));
    }

    public function partnersEdit(int $id): View
    {
        abort_unless(auth()->user()->can('master_data.partners.manage') || auth()->user()->isAdmin(), 403, 'Unauthorized to manage partners.');

        $partner = Partner::findOrFail($id);
        $partnerTypes = PartnerType::cases();

        return view('master-data.partners.edit', compact('partner', 'partnerTypes'));
    }

    public function partnersUpdate(Request $request, int $id): RedirectResponse
    {
        abort_unless(auth()->user()->can('master_data.partners.manage') || auth()->user()->isAdmin(), 403, 'Unauthorized to manage partners.');

        $partner = Partner::findOrFail($id);

        $validated = $request->validate([
            'partner_number' => ['required', 'string', 'max:64', "unique:partners,partner_number,{$partner->id}"],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:customer,supplier,both'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'tax_id' => ['nullable', 'string', 'max:64'],
            'address' => ['nullable', 'string', 'max:500'],
        ]);

        $validated['is_active'] = $request->has('is_active');

        $partner->update($validated);

        return redirect()->route('master-data.partners.index')
            ->with('success', "Partner [{$partner->name}] updated.");
    }

    // =========================================================================
    // 4. WARRANTY MASTER POLICIES
    // =========================================================================

    public function warrantyPlansIndex(Request $request): View
    {
        $query = WarrantyPlan::withCount(['orderItems', 'warranties'])->latest('id');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('coverage_type', 'like', "%{$search}%");
            });
        }

        $plans = $query->paginate(15)->withQueryString();

        return view('master-data.warranty-plans.index', compact('plans'));
    }

    public function warrantyPlansStore(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->can('master_data.products.manage') || auth()->user()->isAdmin(), 403, 'Unauthorized to manage products.');

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:32', 'unique:warranty_plans,code'],
            'name' => ['required', 'string', 'max:128'],
            'duration_months' => ['required', 'integer', 'min:1', 'max:120'],
            'coverage_type' => ['required', 'string', 'max:64'],
            'max_claims' => ['nullable', 'integer', 'min:1'],
            'terms_and_conditions' => ['nullable', 'string', 'max:5000'],
        ]);

        $validated['code'] = strtoupper($validated['code']);
        $validated['is_active'] = $request->has('is_active');

        WarrantyPlan::create($validated);

        return back()->with('success', "Warranty Policy [{$validated['code']}] registered successfully.");
    }

    public function warrantyPlansUpdate(Request $request, int $id): RedirectResponse
    {
        abort_unless(auth()->user()->can('master_data.products.manage') || auth()->user()->isAdmin(), 403, 'Unauthorized to manage products.');

        $plan = WarrantyPlan::findOrFail($id);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:32', "unique:warranty_plans,code,{$plan->id}"],
            'name' => ['required', 'string', 'max:128'],
            'duration_months' => ['required', 'integer', 'min:1', 'max:120'],
            'coverage_type' => ['required', 'string', 'max:64'],
            'max_claims' => ['nullable', 'integer', 'min:1'],
            'terms_and_conditions' => ['nullable', 'string', 'max:5000'],
        ]);

        $validated['code'] = strtoupper($validated['code']);
        $validated['is_active'] = $request->has('is_active');

        $plan->update($validated);

        return back()->with('success', "Warranty Policy [{$plan->code}] updated.");
    }
}
