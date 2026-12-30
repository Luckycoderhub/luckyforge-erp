<?php

namespace App\Http\Controllers\Services;

use App\Http\Controllers\Controller;
use App\Models\CustomerEquipment;
use App\Models\Employee;
use App\Models\Partner;
use App\Models\Product;
use App\Models\ServiceItem;
use App\Models\ServiceTicket;
use App\Models\ServiceTicketItem;
use App\Models\WarehouseLocation;
use App\Services\MaintenanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ServiceTicketController extends Controller
{
    public function __construct(
        protected MaintenanceService $maintenanceService
    ) {}

    public function index(Request $request): View
    {
        $this->authorizeServicePermission('services.view', 'Access Denied: Unauthorized to view Field Service Desk.');

        $query = ServiceTicket::with(['customer', 'technician']);

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('ticket_number', 'like', "%{$s}%")
                  ->orWhere('machine_name', 'like', "%{$s}%")
                  ->orWhere('machine_serial_no', 'like', "%{$s}%")
                  ->orWhere('site_location', 'like', "%{$s}%")
                  ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$s}%"));
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        if ($request->filled('technician_id')) {
            $query->where('assigned_technician_id', $request->technician_id);
        }

        $tickets = $query->latest('id')->paginate(15)->withQueryString();

        $stats = [
            'total_open' => ServiceTicket::open()->count(),
            'dispatched' => ServiceTicket::where('status', 'technician_dispatched')->count(),
            'in_progress' => ServiceTicket::where('status', 'in_progress')->count(),
            'line_down' => ServiceTicket::where('priority', 'urgent_line_down')->whereNotIn('status', ['completed', 'invoiced', 'cancelled'])->count(),
            'completed' => ServiceTicket::completed()->count(),
        ];

        $customers = Partner::customers()->orderBy('name')->get(['id', 'name']);
        $technicians = Employee::active()->orderBy('first_name')->get(['id', 'first_name', 'last_name', 'employee_code']);

        return view('services.tickets.index', compact('tickets', 'stats', 'customers', 'technicians'));
    }

    public function create(): View
    {
        $this->authorizeServicePermission('services.tickets.create', 'Access Denied: Unauthorized to log new breakdown tickets.');

        $customers = Partner::customers()->orderBy('name')->get();
        $technicians = Employee::active()->orderBy('first_name')->get();
        $serviceItems = ServiceItem::active()->orderBy('name')->get();
        $spareProducts = Product::orderBy('name')->get();
        $locations = WarehouseLocation::with('warehouse')->get();
        $customerEquipments = CustomerEquipment::with('customer')->where('is_active', true)->orderBy('model_name')->get();
        $customerEquipmentsData = $customerEquipments->map(fn($e) => [
            'id' => $e->id,
            'customer_id' => $e->customer_id,
            'equipment_code' => $e->equipment_code,
            'model_name' => $e->model_name,
            'serial_number' => $e->serial_number,
            'plant_location' => $e->plant_location,
            'amc_status' => $e->amc_status,
            'is_warranty_covered' => $e->hasActiveCoverage(),
            'coverage_label' => $e->coverage_status_label,
        ])->values()->all();

        return view('services.tickets.create', compact('customers', 'technicians', 'serviceItems', 'spareProducts', 'locations', 'customerEquipments', 'customerEquipmentsData'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeServicePermission('services.tickets.create', 'Access Denied: Unauthorized to log new breakdown tickets.');

        $isWalkin = $request->boolean('is_walkin_customer');

        $validated = $request->validate([
            'customer_equipment_id' => 'nullable|exists:customer_equipment,id',
            'is_walkin_customer' => 'nullable|boolean',
            'customer_id' => $isWalkin ? 'nullable|exists:partners,id' : 'required|exists:partners,id',
            'walkin_customer_name' => $isWalkin ? 'required|string|max:128' : 'nullable|string|max:128',
            'walkin_customer_phone' => 'nullable|string|max:32',
            'walkin_customer_email' => 'nullable|email|max:128',
            'walkin_customer_gstin' => 'nullable|string|max:16',
            'walkin_billing_address' => 'nullable|string',
            'assigned_technician_id' => 'nullable|exists:employees,id',
            'machine_name' => 'required|string|max:128',
            'machine_serial_no' => 'nullable|string|max:64',
            'site_location' => 'required|string|max:255',
            'priority' => 'required|in:normal,high,urgent_line_down',
            'fault_description' => 'required|string',
            'is_warranty_covered' => 'nullable|boolean',
            'scheduled_at' => 'nullable|date',
            'items' => 'nullable|array',
            'items.*.item_type' => 'required|in:service,spare_part',
            'items.*.service_item_id' => 'nullable|exists:service_items,id',
            'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'nullable|numeric|min:0',
            'items.*.tax_percent' => 'nullable|numeric|min:0',
            'items.*.description' => 'nullable|string',
            'items.*.warehouse_location_id' => 'nullable|exists:warehouse_locations,id',
        ]);

        $validated['is_walkin_customer'] = $isWalkin;
        if (!empty($validated['customer_equipment_id']) && empty($validated['customer_id'])) {
            $equipment = CustomerEquipment::find($validated['customer_equipment_id']);
            if ($equipment) {
                $validated['customer_id'] = $equipment->customer_id;
            }
        }

        if ($request->has('is_warranty_covered')) {
            $validated['is_warranty_covered'] = $request->boolean('is_warranty_covered');
        } elseif (!empty($validated['customer_equipment_id'])) {
            $equipment = CustomerEquipment::find($validated['customer_equipment_id']);
            $validated['is_warranty_covered'] = $equipment ? $equipment->hasActiveCoverage() : false;
        } else {
            $validated['is_warranty_covered'] = false;
        }

        $ticket = $this->maintenanceService->createTicket($validated, auth()->user());

        return redirect()->route('services.tickets.show', $ticket->id)
            ->with('success', "Breakdown ticket {$ticket->ticket_number} created and logged successfully.");
    }

    public function show(ServiceTicket $ticket): View
    {
        $this->authorizeServicePermission('services.view', 'Access Denied: Unauthorized to view Service Tickets.');

        $ticket->load(['customer', 'customerEquipment', 'technician.department', 'items.serviceItem', 'items.product', 'items.warehouseLocation.warehouse', 'invoice', 'creator', 'expenseClaims.items']);

        $technicians = Employee::active()->orderBy('first_name')->get();
        $serviceItems = ServiceItem::active()->orderBy('name')->get();
        $spareProducts = Product::orderBy('name')->get();
        $products = $spareProducts;
        $warehouses = \App\Models\Warehouse::all();
        $locations = WarehouseLocation::with('warehouse')->get();

        return view('services.tickets.show', compact('ticket', 'technicians', 'serviceItems', 'spareProducts', 'products', 'warehouses', 'locations'));
    }

    public function dispatch(Request $request, ServiceTicket $ticket): RedirectResponse
    {
        $this->authorizeServicePermission('services.tickets.dispatch', 'Access Denied: Unauthorized to dispatch technicians.');

        $technicianId = $request->input('technician_id') ?? $request->input('assigned_technician_id');
        $request->merge(['technician_id' => $technicianId, 'assigned_technician_id' => $technicianId]);

        $validated = $request->validate([
            'technician_id' => 'required|exists:employees,id',
            'scheduled_at' => 'nullable|date',
        ]);

        $this->maintenanceService->dispatchTechnician($ticket, (int) $validated['technician_id'], $validated['scheduled_at'] ?? null);

        return back()->with('success', "Technician dispatched to client site successfully.");
    }

    public function dispatchTechnician(Request $request, ServiceTicket $ticket): RedirectResponse
    {
        return $this->dispatch($request, $ticket);
    }

    public function start(ServiceTicket $ticket): RedirectResponse
    {
        $this->authorizeServicePermission('services.tickets.complete', 'Access Denied: Unauthorized to update repair work orders.');

        $this->maintenanceService->startWork($ticket);
        return back()->with('success', "Repair work marked in progress.");
    }

    public function startWork(ServiceTicket $ticket): RedirectResponse
    {
        return $this->start($ticket);
    }

    public function addItem(Request $request, ServiceTicket $ticket): RedirectResponse
    {
        $this->authorizeServicePermission('services.tickets.complete', 'Access Denied: Unauthorized to add job card labor or parts.');

        $validated = $request->validate([
            'item_type' => 'required|in:service,spare_part',
            'service_item_id' => 'nullable|exists:service_items,id',
            'product_id' => 'nullable|exists:products,id',
            'quantity' => 'required|numeric|min:0.01',
            'unit_price' => 'nullable|numeric|min:0',
            'tax_percent' => 'nullable|numeric|min:0',
            'description' => 'nullable|string|max:255',
            'warehouse_location_id' => 'nullable|exists:warehouse_locations,id',
            'is_covered_by_warranty' => 'nullable|boolean',
        ]);

        $validated['is_covered_by_warranty'] = $request->boolean('is_covered_by_warranty');

        $this->maintenanceService->addTicketItem($ticket, $validated);

        return back()->with('success', "Line item added to job card.");
    }

    public function removeItem(ServiceTicket $ticket, ServiceTicketItem $item): RedirectResponse
    {
        $this->authorizeServicePermission('services.tickets.complete', 'Access Denied: Unauthorized to remove job card labor or parts.');

        $this->maintenanceService->removeTicketItem($item);
        return back()->with('success', "Line item removed from job card.");
    }

    public function complete(Request $request, ServiceTicket $ticket): RedirectResponse
    {
        $this->authorizeServicePermission('services.tickets.complete', 'Access Denied: Unauthorized to complete repair work orders.');

        $validated = $request->validate([
            'root_cause_analysis' => 'nullable|string',
            'resolution_summary' => 'nullable|string',
        ]);

        $this->maintenanceService->completeTicket($ticket, $validated);

        return back()->with('success', "Breakdown job card completed and parts deducted from warehouse inventory.");
    }

    public function edit(int|ServiceTicket $ticket): View
    {
        $this->authorizeServicePermission('services.tickets.edit', 'Access Denied: Unauthorized to edit service tickets.');

        $ticketId = $ticket instanceof ServiceTicket ? $ticket->id : (int) $ticket;
        $ticket = ServiceTicket::with(['customer', 'customerEquipment', 'technician'])->findOrFail($ticketId);
        abort_if($ticket->status === 'invoiced', 403, 'Invoiced job cards cannot be edited.');

        $customers = Partner::customers()->orderBy('name')->get();
        $technicians = Employee::active()->orderBy('first_name')->get();
        $customerEquipments = CustomerEquipment::where('is_active', true)
            ->when($ticket->customer_id, fn ($q) => $q->where('customer_id', $ticket->customer_id))
            ->orderBy('model_name')
            ->get();

        return view('services.tickets.edit', compact('ticket', 'customers', 'technicians', 'customerEquipments'));
    }

    public function update(Request $request, int|ServiceTicket $ticket): RedirectResponse
    {
        $this->authorizeServicePermission('services.tickets.edit', 'Access Denied: Unauthorized to edit service tickets.');

        $ticketId = $ticket instanceof ServiceTicket ? $ticket->id : (int) $ticket;
        $ticket = ServiceTicket::findOrFail($ticketId);
        abort_if($ticket->status === 'invoiced', 403, 'Invoiced job cards cannot be edited.');

        $validated = $request->validate([
            'customer_equipment_id' => ['nullable', 'exists:customer_equipment,id'],
            'machine_name' => ['required', 'string', 'max:128'],
            'machine_serial_no' => ['nullable', 'string', 'max:64'],
            'site_location' => ['required', 'string', 'max:255'],
            'priority' => ['required', 'in:normal,high,urgent_line_down'],
            'fault_description' => ['required', 'string'],
            'root_cause_analysis' => ['nullable', 'string'],
            'resolution_summary' => ['nullable', 'string'],
            'assigned_technician_id' => ['nullable', 'exists:employees,id'],
            'is_warranty_covered' => ['nullable', 'boolean'],
            'customer_id' => ['nullable', 'exists:partners,id'],
            'is_walkin_customer' => ['nullable', 'boolean'],
            'walkin_customer_name' => ['nullable', 'string', 'max:128'],
            'walkin_customer_phone' => ['nullable', 'string', 'max:32'],
        ]);

        $validated['is_warranty_covered'] = $request->boolean('is_warranty_covered');
        $validated['is_walkin_customer'] = $request->boolean('is_walkin_customer');

        if ($validated['is_walkin_customer']) {
            $validated['customer_id'] = null;
            $validated['customer_equipment_id'] = null;
        }

        if (!empty($validated['assigned_technician_id']) && $ticket->status === 'logged') {
            $validated['status'] = 'technician_dispatched';
            $validated['dispatched_at'] = now();
        }

        $ticket->update($validated);
        $ticket->recalculateTotals();

        return redirect()->route('services.tickets.show', $ticket->id)
            ->with('success', "Service Job Card [{$ticket->ticket_number}] updated successfully.");
    }

    public function sign(Request $request, int|ServiceTicket $ticket): RedirectResponse
    {
        $this->authorizeServicePermission('services.tickets.complete', 'Access Denied: Unauthorized to capture customer sign-off.');

        $ticketId = $ticket instanceof ServiceTicket ? $ticket->id : (int) $ticket;
        $ticket = ServiceTicket::findOrFail($ticketId);

        $validated = $request->validate([
            'customer_signature' => ['required', 'string'],
            'signed_by_name' => ['required', 'string', 'max:128'],
        ]);

        $ticket->update([
            'customer_signature' => $validated['customer_signature'],
            'signed_by_name' => $validated['signed_by_name'],
            'signed_at' => now(),
        ]);

        return back()->with('success', "Customer digital sign-off verified and attached to Job Card [{$ticket->ticket_number}].");
    }

    public function step(Request $request, int|ServiceTicket $ticket): RedirectResponse
    {
        $this->authorizeServicePermission('services.tickets.complete', 'Access Denied: Unauthorized to update repair work orders.');

        $ticketId = $ticket instanceof ServiceTicket ? $ticket->id : (int) $ticket;
        $ticket = ServiceTicket::findOrFail($ticketId);

        $action = $request->input('action');

        match ($action) {
            'start_travel' => $this->maintenanceService->startTravel($ticket),
            'arrived' => $this->maintenanceService->markArrived($ticket),
            'start_work' => $this->maintenanceService->startWork($ticket),
            'complete' => $this->maintenanceService->completeTicket($ticket, [
                'root_cause_analysis' => $request->input('root_cause_analysis', $ticket->root_cause_analysis),
                'resolution_summary' => $request->input('resolution_summary', $ticket->resolution_summary),
            ]),
            default => abort(400, 'Invalid technician stepper action.'),
        };

        return back()->with('success', "Service Job Card [{$ticket->ticket_number}] updated to next stage.");
    }

    public function pdf(int|ServiceTicket $ticket)
    {
        $this->authorizeServicePermission('services.view', 'Access Denied: Unauthorized to view Service Tickets.');

        $ticketId = $ticket instanceof ServiceTicket ? $ticket->id : (int) $ticket;
        $ticket = ServiceTicket::with([
            'customer',
            'customerEquipment',
            'technician.designation',
            'technician.department',
            'items.serviceItem',
            'items.product',
            'createdBy',
            'creator',
        ])->findOrFail($ticketId);

        $company = \App\Models\CompanySetting::first();

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('documents.service-job-card', compact('ticket', 'company'))
            ->setPaper('a4', 'portrait');

        return $pdf->stream("JobCard_{$ticket->ticket_number}.pdf");
    }

    public function invoice(ServiceTicket $ticket): RedirectResponse
    {
        $this->authorizeServicePermission('services.tickets.invoice', 'Access Denied: Unauthorized to generate invoices from job cards.');

        $invoice = $this->maintenanceService->convertToInvoice($ticket);

        return redirect()->route('services.tickets.show', $ticket->id)
            ->with('success', "Tax Invoice #{$invoice->invoice_number} generated for service ticket.");
    }

    public function convertToInvoice(ServiceTicket $ticket): RedirectResponse
    {
        return $this->invoice($ticket);
    }

    private function authorizeServicePermission(string $permission, string $message): void
    {
        abort_unless(auth()->user()?->can($permission), Response::HTTP_FORBIDDEN, $message);
    }
}
