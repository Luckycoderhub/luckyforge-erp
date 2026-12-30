<?php

namespace App\Http\Controllers;

use App\Enums\LeadActivityType;
use App\Enums\LeadPriority;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Models\Partner;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\TaxRate;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarrantyPlan;
use App\Services\CrmService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CrmController extends Controller
{
    public function __construct(
        protected CrmService $crmService
    ) {}

    /**
     * Bento Performance Dashboard & Sales Rep Leaderboard.
     */
    public function dashboard(Request $request): View
    {
        $metrics = $this->crmService->getBentoDashboardMetrics(auth()->user());

        return view('crm.dashboard', compact('metrics'));
    }

    /**
     * Interactive Kanban Pipeline Board.
     */
    public function pipeline(Request $request): View
    {
        $salesReps = User::where(function ($q) {
                $q->where('role', 'sales_rep')
                  ->orWhere('role', 'admin')
                  ->orWhere('role', 'sales_manager')
                  ->orWhereHas('roles', fn ($rq) => $rq->whereIn('slug', ['sales_rep', 'admin', 'sales_manager']));
            })
            ->orderBy('name')
            ->get();

        $selectedRep = $request->query('assigned_to');
        $search = $request->query('search');

        $pipelineData = $this->crmService->getPipelineData(
            $selectedRep ? (int) $selectedRep : null,
            $search,
            auth()->user()
        );

        return view('crm.pipeline', array_merge($pipelineData, [
            'salesReps' => $salesReps,
            'selectedRep' => $selectedRep,
            'search' => $search,
        ]));
    }

    /**
     * AJAX endpoint for per-column pagination ("Load 15 More Deals").
     */
    public function pipelineColumn(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'stage' => ['required', 'string'],
            'page' => ['nullable', 'integer', 'min:1'],
            'assigned_to' => ['nullable', 'integer'],
            'search' => ['nullable', 'string'],
        ]);

        $stage = $validated['stage'];
        $page = (int) ($validated['page'] ?? 1);

        $query = Lead::with(['assignedTo', 'createdBy', 'activities', 'convertedSalesOrder'])
            ->forUser(auth()->user())
            ->where('status', $stage);

        if (!empty($validated['assigned_to'])) {
            $query->where('assigned_to_id', $validated['assigned_to']);
        }

        if (!empty($validated['search'])) {
            $search = $validated['search'];
            $query->where(function ($q) use ($search) {
                $q->where('company_name', 'like', "%{$search}%")
                  ->orWhere('contact_name', 'like', "%{$search}%")
                  ->orWhere('lead_number', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $leads = $query->orderBy('expected_close_date')->paginate(15, ['*'], 'page', $page);

        $html = '';
        foreach ($leads as $lead) {
            $html .= view('crm.partials.lead-kanban-card', ['lead' => $lead])->render();
        }

        return response()->json([
            'success' => true,
            'html' => $html,
            'has_more' => $leads->hasMorePages(),
            'next_page' => $leads->currentPage() + 1,
            'current_page' => $leads->currentPage(),
            'total' => $leads->total(),
        ]);
    }

    /**
     * Fast AJAX Endpoint for Kanban Drag-and-Drop stage progression or standard HTTP redirect.
     */
    public function updateStage(Request $request, int $id): JsonResponse|RedirectResponse
    {
        abort_unless(auth()->user()->can('crm.lead.edit'), 403, 'Unauthorized to update lead stage.');

        $validated = $request->validate([
            'status' => ['required', 'string'],
            'lost_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $lead = Lead::findOrFail($id);

        // Lock converted leads to Won to prevent accidental status regression when a Sales Order exists
        if ($lead->converted_sales_order_id && $validated['status'] !== 'won') {
            $msg = "Lead [{$lead->lead_number}] is already converted to a Sales Order and locked to Won.";
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $msg,
                ], 422);
            }
            return back()->with('error', $msg);
        }

        $oldStatus = $lead->status;
        $updatedLead = $this->crmService->updateStage(
            $lead,
            $validated['status'],
            $validated['lost_reason'] ?? null,
            auth()->user()
        );

        $msg = "Lead {$updatedLead->lead_number} updated to " . ($updatedLead->status_label ?? ($updatedLead->status instanceof LeadStatus ? $updatedLead->status->label() : ucfirst($updatedLead->status))) . ".";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'lead' => [
                    'id' => $updatedLead->id,
                    'lead_number' => $updatedLead->lead_number,
                    'status' => $updatedLead->status instanceof LeadStatus ? $updatedLead->status->value : $updatedLead->status,
                    'status_label' => $updatedLead->status_label,
                    'status_badge' => $updatedLead->status instanceof LeadStatus ? $updatedLead->status->badgeClass() : '',
                    'is_won' => $updatedLead->status === LeadStatus::WON || $updatedLead->status === 'won',
                    'is_lost' => $updatedLead->status === LeadStatus::LOST || $updatedLead->status === 'lost',
                ],
            ]);
        }

        return back()->with('success', $msg);
    }

    /**
     * Display All Leads Directory with advanced filters & search.
     */
    public function index(Request $request): View
    {
        $query = Lead::with(['assignedTo', 'createdBy', 'partner', 'convertedPartner'])
            ->forUser(auth()->user())
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        if ($request->filled('assigned_to')) {
            $query->where('assigned_to_id', $request->assigned_to);
        }

        if ($request->filled('source')) {
            $query->where('source', $request->source);
        }

        if ($request->filled('partner_id')) {
            $query->forPartner((int) $request->partner_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('lead_number', 'like', "%{$search}%")
                  ->orWhere('company_name', 'like', "%{$search}%")
                  ->orWhere('contact_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $leads = $query->paginate(15)->withQueryString();

        $salesReps = User::orderBy('name')->get();
        $statuses = LeadStatus::cases();
        $priorities = LeadPriority::cases();
        $sources = LeadSource::cases();
        $partners = Partner::where('is_active', true)->orderBy('name')->get(['id', 'name', 'partner_number']);
        $selectedPartner = $request->filled('partner_id') ? Partner::find($request->partner_id) : null;

        return view('crm.leads.index', compact('leads', 'salesReps', 'statuses', 'priorities', 'sources', 'partners', 'selectedPartner'));
    }

    /**
     * Show create lead form.
     */
    public function create(Request $request): View
    {
        $salesReps = User::orderBy('name')->get();
        $sources = LeadSource::cases();
        $priorities = LeadPriority::cases();
        $statuses = LeadStatus::cases();
        $partners = Partner::where('is_active', true)->orderBy('name')->get();
        $selectedPartner = $request->filled('partner_id') ? Partner::find($request->partner_id) : null;

        return view('crm.leads.create', compact('salesReps', 'sources', 'priorities', 'statuses', 'partners', 'selectedPartner'));
    }

    /**
     * Store newly created lead.
     */
    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->can('crm.lead.create'), 403, 'Unauthorized to create leads.');

        $validated = $request->validate([
            'partner_id' => ['nullable', 'exists:partners,id'],
            'company_name' => ['required', 'string', 'max:128'],
            'gstin' => ['nullable', 'string', 'max:15'],
            'contact_name' => ['required', 'string', 'max:128'],
            'email' => ['nullable', 'email', 'max:128'],
            'phone' => ['nullable', 'string', 'max:32'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:64'],
            'state' => ['nullable', 'string', 'max:64'],
            'source' => ['required', 'string', 'in:direct,website,trade_show,cold_call,referral'],
            'status' => ['required', 'string', 'in:new,contacted,qualified,proposal_sent,won,lost'],
            'priority' => ['required', 'string', 'in:low,medium,high,urgent'],
            'estimated_value' => ['required', 'numeric', 'min:0'],
            'probability_percent' => ['required', 'integer', 'between:0,100'],
            'expected_close_date' => ['nullable', 'date'],
            'assigned_to_id' => ['nullable', 'exists:users,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $lead = $this->crmService->createLead($validated, auth()->user());

        return redirect()->route('crm.leads.show', $lead->id)
            ->with('success', "Lead [{$lead->lead_number}] created successfully.");
    }

    /**
     * Show comprehensive Lead Cockpit.
     */
    public function show(Request $request, int $id): View
    {
        $lead = Lead::with(['partner', 'assignedTo', 'createdBy', 'convertedPartner', 'convertedSalesOrder', 'activities.user'])
            ->findOrFail($id);

        $salesReps = User::orderBy('name')->get();
        $activityTypes = LeadActivityType::cases();
        $statuses = LeadStatus::cases();

        $warehouses = Warehouse::where('is_active', true)->get();
        $products = Product::with(['unitOfMeasure', 'taxRate', 'defaultWarrantyPlan'])->where('is_active', true)->get();
        $warrantyPlans = WarrantyPlan::where('is_active', true)->get();
        $taxRates = TaxRate::where('is_active', true)->orderBy('rate')->get();

        return view('crm.leads.show', compact('lead', 'salesReps', 'activityTypes', 'statuses', 'warehouses', 'products', 'warrantyPlans', 'taxRates'));
    }

    /**
     * Reassign Lead ownership to a different sales representative.
     */
    public function reassign(Request $request, int $id): RedirectResponse|JsonResponse
    {
        if (!auth()->user()->can('crm.lead.reassign') && !auth()->user()->isAdmin()) {
            abort(403, 'Unauthorized to reassign lead ownership.');
        }

        $validated = $request->validate([
            'assigned_to_id' => ['nullable', 'exists:users,id'],
        ]);

        $lead = Lead::findOrFail($id);
        $oldRep = $lead->assignedTo?->name ?? 'Unassigned';
        $lead->update(['assigned_to_id' => $validated['assigned_to_id']]);
        $lead->load('assignedTo');
        $newRep = $lead->assignedTo?->name ?? 'Unassigned';

        \App\Models\LeadActivity::create([
            'lead_id' => $lead->id,
            'user_id' => auth()->id(),
            'activity_type' => LeadActivityType::NOTE,
            'description' => "Deal ownership reassigned from {$oldRep} to {$newRep} by " . auth()->user()->name . ".",
            'completed_at' => now(),
        ]);

        $msg = "Lead ownership reassigned to {$newRep}.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'assigned_to' => $lead->assignedTo,
            ]);
        }

        return back()->with('success', $msg);
    }

    /**
     * Show edit lead form.
     */
    public function edit(int $id): View
    {
        abort_unless(auth()->user()->can('crm.lead.edit'), 403, 'Unauthorized to edit leads.');

        $lead = Lead::findOrFail($id);
        $salesReps = User::orderBy('name')->get();
        $sources = LeadSource::cases();
        $priorities = LeadPriority::cases();
        $statuses = LeadStatus::cases();
        $partners = Partner::where('is_active', true)->orderBy('name')->get();

        return view('crm.leads.edit', compact('lead', 'salesReps', 'sources', 'priorities', 'statuses', 'partners'));
    }

    /**
     * Update lead details.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        abort_unless(auth()->user()->can('crm.lead.edit'), 403, 'Unauthorized to edit leads.');

        $lead = Lead::findOrFail($id);

        $validated = $request->validate([
            'partner_id' => ['nullable', 'exists:partners,id'],
            'company_name' => ['required', 'string', 'max:128'],
            'gstin' => ['nullable', 'string', 'max:15'],
            'contact_name' => ['required', 'string', 'max:128'],
            'email' => ['nullable', 'email', 'max:128'],
            'phone' => ['nullable', 'string', 'max:32'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:64'],
            'state' => ['nullable', 'string', 'max:64'],
            'source' => ['required', 'string', 'in:direct,website,trade_show,cold_call,referral'],
            'status' => ['required', 'string', 'in:new,contacted,qualified,proposal_sent,won,lost'],
            'priority' => ['required', 'string', 'in:low,medium,high,urgent'],
            'estimated_value' => ['required', 'numeric', 'min:0'],
            'probability_percent' => ['required', 'integer', 'between:0,100'],
            'expected_close_date' => ['nullable', 'date'],
            'assigned_to_id' => ['nullable', 'exists:users,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'lost_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $this->crmService->updateLead($lead, $validated, auth()->user());

        return redirect()->route('crm.leads.show', $lead->id)
            ->with('success', "Lead [{$lead->lead_number}] updated successfully.");
    }

    /**
     * Delete lead.
     */
    public function destroy(int $id): RedirectResponse
    {
        abort_unless(auth()->user()->can('crm.lead.delete'), 403, 'Unauthorized to delete leads.');

        $lead = Lead::findOrFail($id);
        $number = $lead->lead_number;
        $lead->delete();

        return redirect()->route('crm.leads.index')
            ->with('success', "Lead [{$number}] deleted successfully.");
    }

    /**
     * Quick Log Activity (Call, Email, Meeting, Note).
     */
    public function logActivity(Request $request, int $id)
    {
        abort_unless(auth()->user()->can('crm.activity.manage'), 403, 'Unauthorized to log commercial activities.');

        $lead = Lead::findOrFail($id);

        $validated = $request->validate([
            'activity_type' => ['required', 'string', 'in:call,email,meeting,note'],
            'description' => ['required', 'string', 'max:2000'],
            'scheduled_at' => ['nullable', 'date'],
        ]);

        $activity = $this->crmService->logActivity($lead, [
            'activity_type' => LeadActivityType::from($validated['activity_type']),
            'description' => $validated['description'],
            'scheduled_at' => $validated['scheduled_at'] ?? null,
            'completed_at' => now(),
        ], auth()->user());

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Activity logged successfully.',
                'activity' => $activity->load('user'),
            ]);
        }

        return redirect()->route('crm.leads.show', $lead->id)
            ->with('success', 'Activity logged to timeline.');
    }

    /**
     * 1-Click Conversion to Customer Partner and Sales Order!
     */
    public function convert(Request $request, int $id)
    {
        abort_unless(auth()->user()->can('crm.lead.convert'), 403, 'Unauthorized to convert leads.');

        $lead = Lead::findOrFail($id);

        $validated = $request->validate([
            'warehouse_id' => ['nullable', 'exists:warehouses,id'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'gstin' => ['nullable', 'string', 'max:15'],
            'state' => ['nullable', 'string', 'max:64'],
            'city' => ['nullable', 'string', 'max:64'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:128'],
            'delivery_due_date' => ['nullable', 'date'],
            'items' => ['nullable', 'array'],
            'items.*.product_id' => ['nullable', 'exists:products,id'],
            'items.*.ordered_quantity' => ['nullable', 'numeric', 'min:0.0001'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.warranty_plan_id' => ['nullable', 'exists:warranty_plans,id'],
            'items.*.tax_rate_id' => ['nullable', 'exists:tax_rates,id'],
        ]);

        try {
            $order = $this->crmService->convertLead($lead, auth()->user(), $request->all());
            $customerName = $order->customer?->name ?? 'Customer';

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "Lead converted into Customer [{$customerName}] and Sales Order [{$order->so_number}]!",
                    'partner_id' => $order->customer_id,
                    'sales_order_id' => $order->id,
                    'redirect_url' => route('sales.orders.show', $order->id),
                ]);
            }

            return redirect()->route('sales.orders.show', $order->id)
                ->with('success', "🎉 Deal Won! Lead [{$lead->lead_number}] successfully converted into Customer [{$customerName}] and Sales Order [{$order->so_number}].");
        } catch (\Exception $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Conversion failed: ' . $e->getMessage(),
                ], 422);
            }

            return redirect()->back()
                ->with('error', 'Conversion failed: ' . $e->getMessage());
        }
    }
}
