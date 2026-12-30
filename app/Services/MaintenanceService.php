<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\StockMovementType;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\ServiceItem;
use App\Models\ServiceTicket;
use App\Models\ServiceTicketItem;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class MaintenanceService
{
    public function __construct(
        protected ?InventoryService $inventoryService = null
    ) {
        $this->inventoryService = $inventoryService ?? app(InventoryService::class);
    }

    /**
     * Log a new breakdown incident / machine job card.
     */
    public function createTicket(array $data, User $creator): ServiceTicket
    {
        return DB::transaction(function () use ($data, $creator) {
            $ticketNumber = $data['ticket_number'] ?? ServiceTicket::generateTicketNumber();
            $status = !empty($data['assigned_technician_id']) ? 'technician_dispatched' : 'logged';
            $isWalkin = (bool) ($data['is_walkin_customer'] ?? false);

            $equipment = !empty($data['customer_equipment_id']) ? \App\Models\CustomerEquipment::find($data['customer_equipment_id']) : null;
            $isWarranty = isset($data['is_warranty_covered']) 
                ? (bool) $data['is_warranty_covered'] 
                : ($equipment ? $equipment->hasActiveCoverage() : false);

            $ticket = ServiceTicket::create([
                'ticket_number' => $ticketNumber,
                'customer_id' => $isWalkin ? null : ($data['customer_id'] ?? null),
                'customer_equipment_id' => $data['customer_equipment_id'] ?? null,
                'is_walkin_customer' => $isWalkin,
                'walkin_customer_name' => $isWalkin ? ($data['walkin_customer_name'] ?? null) : null,
                'walkin_customer_phone' => $isWalkin ? ($data['walkin_customer_phone'] ?? null) : null,
                'walkin_customer_email' => $isWalkin ? ($data['walkin_customer_email'] ?? null) : null,
                'walkin_customer_gstin' => $isWalkin ? ($data['walkin_customer_gstin'] ?? null) : null,
                'walkin_billing_address' => $isWalkin ? ($data['walkin_billing_address'] ?? null) : null,
                'assigned_technician_id' => $data['assigned_technician_id'] ?? null,
                'machine_name' => $data['machine_name'],
                'machine_serial_no' => $data['machine_serial_no'] ?? null,
                'site_location' => $data['site_location'],
                'priority' => $data['priority'] ?? 'normal',
                'fault_description' => $data['fault_description'],
                'root_cause_analysis' => $data['root_cause_analysis'] ?? null,
                'resolution_summary' => $data['resolution_summary'] ?? null,
                'status' => $data['status'] ?? $status,
                'is_warranty_covered' => $isWarranty,
                'scheduled_at' => $data['scheduled_at'] ?? now(),
                'dispatched_at' => !empty($data['assigned_technician_id']) ? now() : null,
                'created_by_id' => $creator->id,
            ]);

            // Add optional initial items
            if (!empty($data['items']) && is_array($data['items'])) {
                foreach ($data['items'] as $itemRow) {
                    $this->addTicketItem($ticket, $itemRow);
                }
            }

            return $ticket->fresh(['customer', 'technician', 'items']);
        });
    }

    /**
     * Dispatch an authorized field technician.
     */
    public function dispatchTechnician(ServiceTicket $ticket, int $technicianId, ?string $scheduledAt = null): ServiceTicket
    {
        $ticket->update([
            'assigned_technician_id' => $technicianId,
            'status' => 'technician_dispatched',
            'dispatched_at' => now(),
            'scheduled_at' => $scheduledAt ?? ($ticket->scheduled_at ?? now()),
        ]);

        return $ticket->fresh();
    }

    /**
     * Start travel to customer site.
     */
    public function startTravel(ServiceTicket $ticket): ServiceTicket
    {
        $ticket->update([
            'status' => 'technician_dispatched',
            'travel_started_at' => now(),
            'dispatched_at' => $ticket->dispatched_at ?? now(),
        ]);
        return $ticket->fresh();
    }

    /**
     * Mark technician arrived on client site.
     */
    public function markArrived(ServiceTicket $ticket): ServiceTicket
    {
        $ticket->update([
            'status' => 'in_progress',
            'arrived_at' => now(),
        ]);
        return $ticket->fresh();
    }

    /**
     * Mark repair work in progress on client site.
     */
    public function startWork(ServiceTicket $ticket): ServiceTicket
    {
        $ticket->update([
            'status' => 'in_progress',
            'work_started_at' => $ticket->work_started_at ?? now(),
        ]);
        return $ticket->fresh();
    }

    /**
     * Add labor line or spare part to job card.
     */
    public function addTicketItem(ServiceTicket $ticket, array $itemData): ServiceTicketItem
    {
        $itemType = $itemData['item_type'] ?? 'service';
        $quantity = (float) ($itemData['quantity'] ?? 1.0);
        $taxPercent = (float) ($itemData['tax_percent'] ?? 18.0);
        $unitPrice = (float) ($itemData['unit_price'] ?? 0.0);
        $description = $itemData['description'] ?? '';
        $hsnSac = $itemData['hsn_sac_code'] ?? null;
        $isWarranty = (bool) ($itemData['is_covered_by_warranty'] ?? $ticket->is_warranty_covered);

        if ($itemType === 'service' && !empty($itemData['service_item_id'])) {
            $service = ServiceItem::find($itemData['service_item_id']);
            if ($service) {
                $description = $description ?: $service->name;
                $hsnSac = $hsnSac ?: $service->sac_code;
                $unitPrice = $unitPrice ?: (float) $service->standard_rate;
                $taxPercent = $taxPercent ?: (float) $service->tax_percent;
            }
        } elseif ($itemType === 'spare_part' && !empty($itemData['product_id'])) {
            $product = Product::find($itemData['product_id']);
            if ($product) {
                $description = $description ?: $product->name;
                $hsnSac = $hsnSac ?: ($product->hsn_code ?? '8479');
                $unitPrice = $unitPrice ?: (float) ($product->sales_price ?? 0.0);
            }
        }

        $base = $quantity * $unitPrice;
        $taxAmount = $isWarranty ? 0.0 : round($base * ($taxPercent / 100), 2);
        $lineTotal = $isWarranty ? 0.0 : round($base + $taxAmount, 2);

        $item = ServiceTicketItem::create([
            'service_ticket_id' => $ticket->id,
            'item_type' => $itemType,
            'service_item_id' => $itemData['service_item_id'] ?? null,
            'product_id' => $itemData['product_id'] ?? null,
            'description' => $description ?: 'Maintenance Service Line',
            'hsn_sac_code' => $hsnSac,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'tax_percent' => $taxPercent,
            'tax_amount' => $taxAmount,
            'line_total' => $lineTotal,
            'is_covered_by_warranty' => $isWarranty,
            'warehouse_location_id' => $itemData['warehouse_location_id'] ?? null,
        ]);

        $ticket->recalculateTotals();

        return $item;
    }

    /**
     * Remove line item and refresh totals.
     */
    public function removeTicketItem(ServiceTicketItem $item): void
    {
        $ticket = $item->ticket;
        $item->delete();
        $ticket->recalculateTotals();
    }

    /**
     * Complete breakdown job card, deduct warehouse spare parts, and summarize root cause.
     */
    public function completeTicket(ServiceTicket $ticket, array $details = []): ServiceTicket
    {
        return DB::transaction(function () use ($ticket, $details) {
            // Deduct consumed warehouse spare parts from inventory
            foreach ($ticket->items as $item) {
                if ($item->item_type === 'spare_part' && $item->product_id) {
                    $product = Product::find($item->product_id);
                    if ($product) {
                        $loc = $item->warehouse_location_id ? WarehouseLocation::find($item->warehouse_location_id) : null;
                        $warehouse = $loc ? $loc->warehouse : Warehouse::first();

                        if ($warehouse && $this->inventoryService) {
                            try {
                                $this->inventoryService->recordMovement(
                                    product: $product,
                                    warehouse: $warehouse,
                                    type: StockMovementType::ADJUSTMENT_OUT,
                                    direction: 'out',
                                    quantity: (float) $item->quantity,
                                    unitCost: (float) ($product->cost_price ?? $item->unit_price),
                                    reference: $ticket,
                                    notes: "Consumed in Machine Breakdown Job {$ticket->ticket_number} ({$ticket->machine_name})",
                                    location: $loc
                                );
                            } catch (\Throwable $e) {
                                // If inventory check fails due to stock levels, continue or handle
                            }
                        }
                    }
                }
            }

            $ticket->update([
                'status' => 'completed',
                'completed_at' => now(),
                'root_cause_analysis' => $details['root_cause_analysis'] ?? $ticket->root_cause_analysis,
                'resolution_summary' => $details['resolution_summary'] ?? $ticket->resolution_summary,
            ]);

            $ticket->recalculateTotals();

            return $ticket->fresh(['customer', 'technician', 'items']);
        });
    }

    /**
     * Convert completed breakdown ticket into an official Accounts Receivable Tax Invoice.
     */
    public function convertToInvoice(ServiceTicket $ticket): Invoice
    {
        if ($ticket->invoice_id) {
            return $ticket->invoice;
        }

        return DB::transaction(function () use ($ticket) {
            $ym = date('Ym');
            $prefix = "INV-SVC-{$ym}-";
            $latest = Invoice::where('invoice_number', 'like', "{$prefix}%")->orderBy('id', 'desc')->value('invoice_number');
            if ($latest && preg_match('/(\d+)$/', $latest, $m)) {
                $seq = str_pad((string) ((int) $m[1] + 1), 4, '0', STR_PAD_LEFT);
            } else {
                $seq = '0001';
            }
            $invoiceNumber = $prefix . $seq;

            $subtotal = (float) $ticket->total_labor_amount + (float) $ticket->total_parts_amount;
            $taxAmount = (float) $ticket->total_tax_amount;
            $totalAmount = (float) $ticket->grand_total;

            $customerId = $ticket->customer_id;
            if (!$customerId && $ticket->is_walkin_customer) {
                $walkinName = $ticket->walkin_customer_name ?: 'Walk-In Customer';
                $partnerCode = 'WALK-' . strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $ticket->walkin_customer_phone ?: $walkinName), 0, 8)) . '-' . substr(uniqid(), -4);
                $partner = \App\Models\Partner::firstOrCreate(
                    [
                        'name' => $walkinName,
                        'type' => 'customer',
                    ],
                    [
                        'partner_number' => $partnerCode,
                        'phone' => $ticket->walkin_customer_phone,
                        'email' => $ticket->walkin_customer_email,
                        'address' => $ticket->walkin_billing_address ?: $ticket->site_location,
                    ]
                );
                $customerId = $partner->id;
            }

            $invoice = Invoice::create([
                'invoice_number' => $invoiceNumber,
                'customer_id' => $customerId,
                'sales_order_id' => null,
                'invoice_date' => now()->toDateString(),
                'due_date' => now()->addDays(15)->toDateString(),
                'subtotal_amount' => $subtotal,
                'tax_rate' => 18.00,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'paid_amount' => $ticket->is_warranty_covered ? $totalAmount : 0.00,
                'status' => $ticket->is_warranty_covered ? InvoiceStatus::PAID : InvoiceStatus::DRAFT,
                'notes' => "Field Service Job Card #{$ticket->ticket_number} — Machine: {$ticket->machine_name} (S/N: {$ticket->machine_serial_no}). Site: {$ticket->site_location}" . ($ticket->is_walkin_customer ? " [Walk-In Customer: {$ticket->walkin_customer_name}]" : ""),
            ]);

            $ticket->update([
                'invoice_id' => $invoice->id,
                'status' => 'invoiced',
            ]);

            return $invoice;
        });
    }
}
