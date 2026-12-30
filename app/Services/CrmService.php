<?php

namespace App\Services;

use App\Enums\LeadActivityType;
use App\Enums\LeadPriority;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\PartnerType;
use App\Enums\SalesOrderStatus;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Partner;
use App\Models\SalesOrder;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CrmService
{
    /**
     * Create a new Lead with attribution and initial activity.
     */
    public function createLead(array $data, ?User $creator = null): Lead
    {
        $creatorId = $creator?->id ?? auth()->id() ?? 1;

        return DB::transaction(function () use ($data, $creatorId) {
            $lead = Lead::create([
                'partner_id' => $data['partner_id'] ?? null,
                'company_name' => $data['company_name'],
                'gstin' => $data['gstin'] ?? null,
                'contact_name' => $data['contact_name'],
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'city' => $data['city'] ?? null,
                'state' => $data['state'] ?? null,
                'source' => $data['source'] ?? LeadSource::DIRECT->value,
                'status' => $data['status'] ?? LeadStatus::NEW->value,
                'priority' => $data['priority'] ?? LeadPriority::MEDIUM->value,
                'estimated_value' => $data['estimated_value'] ?? 0.00,
                'probability_percent' => $data['probability_percent'] ?? 50,
                'expected_close_date' => $data['expected_close_date'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by_id' => $creatorId,
                'assigned_to_id' => $data['assigned_to_id'] ?? $creatorId,
            ]);

            // Record creation activity
            LeadActivity::create([
                'lead_id' => $lead->id,
                'user_id' => $creatorId,
                'activity_type' => LeadActivityType::NOTE,
                'description' => "Lead {$lead->lead_number} created for {$lead->company_name}.",
                'completed_at' => now(),
            ]);

            return $lead;
        });
    }

    /**
     * Update an existing Lead.
     */
    public function updateLead(Lead $lead, array $data, ?User $actor = null): Lead
    {
        $oldPartnerId = $lead->partner_id;
        $lead->update($data);

        if (array_key_exists('partner_id', $data) && (int) ($data['partner_id'] ?? 0) !== (int) ($oldPartnerId ?? 0)) {
            $actorId = $actor?->id ?? auth()->id() ?? 1;
            $lead->load('partner');
            if ($lead->partner) {
                LeadActivity::create([
                    'lead_id' => $lead->id,
                    'user_id' => $actorId,
                    'activity_type' => LeadActivityType::NOTE,
                    'description' => "Associated partner linked: {$lead->partner->name} ({$lead->partner->partner_number}).",
                    'completed_at' => now(),
                ]);
            } else {
                LeadActivity::create([
                    'lead_id' => $lead->id,
                    'user_id' => $actorId,
                    'activity_type' => LeadActivityType::NOTE,
                    'description' => "Unlinked partner from lead.",
                    'completed_at' => now(),
                ]);
            }
        }

        return $lead->fresh(['partner', 'assignedTo', 'createdBy', 'convertedPartner', 'convertedSalesOrder']);
    }

    /**
     * Transition a lead through pipeline stages.
     */
    public function updateStage(Lead $lead, LeadStatus|string $newStatus, ?string $lostReason = null, ?User $actor = null): Lead
    {
        if ($lostReason instanceof User) {
            $tempActor = $lostReason;
            $lostReason = is_string($actor) ? $actor : null;
            $actor = $tempActor;
        }

        $statusEnum = is_string($newStatus) ? LeadStatus::from($newStatus) : $newStatus;
        $oldStatus = $lead->status;
        $actorId = $actor?->id ?? auth()->id() ?? $lead->assigned_to_id ?? 1;

        if ($oldStatus === $statusEnum) {
            return $lead;
        }

        // Lock converted leads to Won to prevent accidental status regression when a Sales Order exists
        if ($lead->converted_sales_order_id && $statusEnum !== LeadStatus::WON) {
            throw new \InvalidArgumentException("Lead [{$lead->lead_number}] is already converted to Sales Order [{$lead->convertedSalesOrder?->so_number}] and locked to Won.");
        }

        return DB::transaction(function () use ($lead, $statusEnum, $oldStatus, $lostReason, $actorId) {
            $updateData = ['status' => $statusEnum];

            if ($statusEnum === LeadStatus::LOST) {
                $updateData['lost_reason'] = $lostReason;
            } elseif ($statusEnum === LeadStatus::WON && !$lead->converted_at) {
                $updateData['converted_at'] = now();
            }

            $lead->update($updateData);

            // Log stage change activity
            $oldLabel = $oldStatus instanceof LeadStatus ? $oldStatus->label() : (string) $oldStatus;
            $newLabel = $statusEnum->label();
            $desc = "Stage transitioned from '{$oldLabel}' to '{$newLabel}'.";
            if ($statusEnum === LeadStatus::LOST && $lostReason) {
                $desc .= " Reason: {$lostReason}";
            }

            LeadActivity::create([
                'lead_id' => $lead->id,
                'user_id' => $actorId,
                'activity_type' => LeadActivityType::STAGE_CHANGE,
                'description' => $desc,
                'completed_at' => now(),
            ]);

            return $lead->fresh(['assignedTo', 'activities']);
        });
    }

    /**
     * Log a commercial interaction or task activity.
     */
    public function logActivity(Lead $lead, array $data, ?User $actor = null): LeadActivity
    {
        $actorId = $actor?->id ?? auth()->id() ?? 1;

        return LeadActivity::create([
            'lead_id' => $lead->id,
            'user_id' => $actorId,
            'activity_type' => $data['activity_type'],
            'description' => $data['description'],
            'scheduled_at' => $data['scheduled_at'] ?? null,
            'completed_at' => $data['completed_at'] ?? now(),
        ]);
    }

    /**
     * Converts a Lead into a Customer Partner and Sales Order (with line items if provided).
     *
     * @param Lead $lead
     * @param User|array $actorOrData
     * @param array|User|null $dataOrActor
     * @return SalesOrder
     */
    public function convertLead(Lead $lead, User|array $actorOrData = [], array|User|null $dataOrActor = null): SalesOrder
    {
        if ($actorOrData instanceof User) {
            $actor = $actorOrData;
            $data = is_array($dataOrActor) ? $dataOrActor : [];
        } elseif (is_array($actorOrData)) {
            $data = $actorOrData;
            $actor = $dataOrActor instanceof User ? $dataOrActor : (auth()->user() ?? User::find($lead->assigned_to_id ?? 1));
        } else {
            $actor = auth()->user() ?? User::find($lead->assigned_to_id ?? 1);
            $data = [];
        }

        $actorId = $actor?->id ?? auth()->id() ?? 1;

        return DB::transaction(function () use ($lead, $data, $actor, $actorId) {
            // 1. Resolve or Create Customer Partner
            if (!empty($lead->partner_id)) {
                $customer = Partner::findOrFail($lead->partner_id);
            } elseif ($lead->converted_partner_id) {
                $customer = Partner::findOrFail($lead->converted_partner_id);
            } else {
                $customer = null;
                if ($lead->email) {
                    $customer = Partner::where('email', $lead->email)->first();
                }
                if (!$customer && $lead->company_name) {
                    $customer = Partner::where('name', $lead->company_name)->first();
                }
            }

            if ($customer) {
                $customerUpdate = [];
                if (!empty($data['gstin'])) {
                    $customerUpdate['tax_id'] = $data['gstin'];
                } elseif (!empty($lead->gstin) && empty($customer->tax_id)) {
                    $customerUpdate['tax_id'] = $lead->gstin;
                }

                if (!empty($data['customer_name'])) {
                    $customerUpdate['name'] = $data['customer_name'];
                }

                if (!empty($data['address'])) {
                    $customerUpdate['address'] = $data['address'];
                } elseif (!empty($lead->address) && empty($customer->address)) {
                    $customerUpdate['address'] = $lead->address;
                }

                if (!empty($data['phone'])) {
                    $customerUpdate['phone'] = $data['phone'];
                }
                if (!empty($data['email'])) {
                    $customerUpdate['email'] = $data['email'];
                }

                if ($customer->type === PartnerType::SUPPLIER) {
                    $customerUpdate['type'] = PartnerType::BOTH;
                }

                if (!empty($customerUpdate)) {
                    $customer->update($customerUpdate);
                }
            } else {
                $partnerNumber = 'CUST-' . date('Ym') . '-' . str_pad((string) (Partner::count() + 1), 3, '0', STR_PAD_LEFT);
                while (Partner::where('partner_number', $partnerNumber)->exists()) {
                    $partnerNumber = 'CUST-' . date('Ym') . '-' . rand(100, 999);
                }
                $custName = $data['customer_name'] ?? $lead->company_name ?: $lead->contact_name;
                $custGst = $data['gstin'] ?? $lead->gstin;
                $custAddr = $data['address'] ?? $lead->address ?? trim(($lead->city ?? '') . ($lead->state ? ', ' . $lead->state : ''), ', ');
                $customer = Partner::create([
                    'partner_number' => $partnerNumber,
                    'name' => $custName,
                    'tax_id' => $custGst,
                    'type' => PartnerType::CUSTOMER,
                    'email' => $data['email'] ?? $lead->email,
                    'phone' => $data['phone'] ?? $lead->phone,
                    'address' => $custAddr,
                    'is_active' => true,
                ]);
            }

            // 2. Prepare items: use submitted items or create default line
            $warehouseId = $data['warehouse_id'] ?? (\App\Models\Warehouse::first()?->id ?? 1);
            $rawItems = $data['items'] ?? [];

            $validItems = [];
            if (is_array($rawItems)) {
                foreach ($rawItems as $item) {
                    if (!empty($item['product_id']) && (float) ($item['ordered_quantity'] ?? 0) > 0) {
                        $validItems[] = [
                            'product_id' => (int) $item['product_id'],
                            'ordered_quantity' => (float) $item['ordered_quantity'],
                            'unit_price' => (float) ($item['unit_price'] ?? 0),
                            'warranty_plan_id' => !empty($item['warranty_plan_id']) ? (int) $item['warranty_plan_id'] : null,
                            'tax_rate_id' => !empty($item['tax_rate_id']) ? (int) $item['tax_rate_id'] : null,
                            'notes' => $item['notes'] ?? null,
                        ];
                    }
                }
            }

            // 3. Resolve or Create Sales Order
            if ($lead->converted_sales_order_id) {
                $order = SalesOrder::findOrFail($lead->converted_sales_order_id);
            } else {
                $soNumber = 'SO-' . date('Ymd') . '-' . rand(1000, 9999);
                while (SalesOrder::where('so_number', $soNumber)->exists()) {
                    $soNumber = 'SO-' . date('Ymd') . '-' . rand(1000, 9999);
                }

                if (!empty($validItems)) {
                    $salesService = app(\App\Services\SalesService::class);
                    $order = $salesService->createSalesOrder(
                        $customer,
                        [
                            'so_number' => $soNumber,
                            'order_date' => now()->toDateString(),
                            'delivery_due_date' => $data['delivery_due_date'] ?? $lead->expected_close_date?->toDateString() ?? now()->addDays(7)->toDateString(),
                            'notes' => "Converted from CRM Lead [{$lead->lead_number}]. Initial Contact: {$lead->contact_name} ({$lead->phone}). " . ($lead->notes ?? ''),
                        ],
                        $validItems
                    );
                } else {
                    $order = SalesOrder::create([
                        'so_number' => $soNumber,
                        'customer_id' => $customer->id,
                        'status' => SalesOrderStatus::DRAFT,
                        'order_date' => now()->toDateString(),
                        'delivery_due_date' => $data['delivery_due_date'] ?? $lead->expected_close_date?->toDateString() ?? now()->addDays(14)->toDateString(),
                        'total_amount' => (float) $lead->estimated_value,
                        'notes' => "Converted from CRM Lead [{$lead->lead_number}]. Initial Contact: {$lead->contact_name} ({$lead->phone}). " . ($lead->notes ?? ''),
                    ]);
                }
            }

            // 4. Update Lead to Won & Link references
            $leadUpdate = [
                'status' => LeadStatus::WON,
                'converted_partner_id' => $customer->id,
                'converted_sales_order_id' => $order->id,
                'converted_at' => now(),
            ];
            if (empty($lead->partner_id)) {
                $leadUpdate['partner_id'] = $customer->id;
            }
            if (!empty($data['gstin'])) {
                $leadUpdate['gstin'] = $data['gstin'];
            }
            if (!empty($data['address'])) {
                $leadUpdate['address'] = $data['address'];
            }
            if (!empty($data['city'])) {
                $leadUpdate['city'] = $data['city'];
            }
            if (!empty($data['state'])) {
                $leadUpdate['state'] = $data['state'];
            }
            if (!empty($data['customer_name'])) {
                $leadUpdate['company_name'] = $data['customer_name'];
            }

            $lead->update($leadUpdate);

            LeadActivity::create([
                'lead_id' => $lead->id,
                'user_id' => $actorId,
                'activity_type' => LeadActivityType::STAGE_CHANGE,
                'description' => "Lead successfully converted into Customer [{$customer->name}] and Sales Order [{$order->so_number}].",
                'completed_at' => now(),
            ]);

            return $order->load(['customer', 'items.product', 'items.taxRate', 'items.warrantyPlan']);
        });
    }

    /**
     * Get Pipeline Data structured for Kanban View.
     */
    public function getPipelineData(?int $assignedToId = null, ?string $search = null, ?User $user = null): array
    {
        $query = Lead::with(['assignedTo', 'createdBy', 'activities', 'convertedSalesOrder']);

        if ($user) {
            $query->forUser($user);
        }

        if ($assignedToId) {
            $query->where('assigned_to_id', $assignedToId);
        }

        if ($search) {
            $query->where(function (Builder $q) use ($search) {
                $q->where('company_name', 'like', "%{$search}%")
                  ->orWhere('contact_name', 'like', "%{$search}%")
                  ->orWhere('lead_number', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $allLeads = $query->orderBy('expected_close_date')->get();

        $columns = [];
        $totalPipelineValue = 0.0;
        $totalWeightedValue = 0.0;

        foreach (LeadStatus::pipelineStages() as $stage) {
            $stageLeads = $allLeads->where('status', $stage)->values();
            $stageValue = (float) $stageLeads->sum('estimated_value');
            $stageWeighted = (float) $stageLeads->sum(fn (Lead $l) => $l->weighted_value);

            if ($stage->isOpen()) {
                $totalPipelineValue += $stageValue;
                $totalWeightedValue += $stageWeighted;
            }

            $columns[$stage->value] = [
                'stage' => $stage,
                'leads' => $stageLeads,
                'count' => $stageLeads->count(),
                'total_value' => $stageValue,
                'weighted_value' => $stageWeighted,
            ];
        }

        return [
            'columns' => $columns,
            'total_pipeline_value' => $totalPipelineValue,
            'total_weighted_value' => $totalWeightedValue,
            'total_leads_count' => $allLeads->count(),
        ];
    }

    /**
     * Get Bento Dashboard Analytics & Sales Rep Leaderboard.
     */
    public function getBentoDashboardMetrics(?User $user = null): array
    {
        $query = Lead::with('assignedTo');
        if ($user) {
            $query->forUser($user);
        }
        $leads = $query->get();

        $totalLeads = $leads->count();
        $openLeads = $leads->filter(fn (Lead $l) => $l->status->isOpen());
        $wonLeads = $leads->filter(fn (Lead $l) => $l->status === LeadStatus::WON);
        $lostLeads = $leads->filter(fn (Lead $l) => $l->status === LeadStatus::LOST);

        $closedCount = $wonLeads->count() + $lostLeads->count();
        $winRate = $closedCount > 0 ? round(($wonLeads->count() / $closedCount) * 100, 1) : 0.0;

        $pipelineValue = (float) $openLeads->sum('estimated_value');
        $weightedPipelineValue = (float) $openLeads->sum(fn (Lead $l) => $l->weighted_value);
        $wonRevenue = (float) $wonLeads->sum('estimated_value');
        $avgDealSize = $totalLeads > 0 ? round((float) $leads->sum('estimated_value') / $totalLeads, 2) : 0.0;

        // Sales Rep Leaderboard
        $repGroups = $leads->groupBy('assigned_to_id');
        $leaderboard = [];

        foreach ($repGroups as $repId => $repLeads) {
            if (!$repId) {
                continue;
            }

            $repUser = $repLeads->first()?->assignedTo;
            if (!$repUser) {
                continue;
            }

            $repWon = $repLeads->where('status', LeadStatus::WON);
            $repLost = $repLeads->where('status', LeadStatus::LOST);
            $repClosed = $repWon->count() + $repLost->count();
            $repWinRate = $repClosed > 0 ? round(($repWon->count() / $repClosed) * 100, 1) : 0.0;

            $leaderboard[] = [
                'user' => $repUser,
                'assigned_count' => $repLeads->count(),
                'won_count' => $repWon->count(),
                'lost_count' => $repLost->count(),
                'active_count' => $repLeads->filter(fn (Lead $l) => $l->status->isOpen())->count(),
                'won_revenue' => (float) $repWon->sum('estimated_value'),
                'pipeline_value' => (float) $repLeads->filter(fn (Lead $l) => $l->status->isOpen())->sum('estimated_value'),
                'win_rate' => $repWinRate,
            ];
        }

        // Sort leaderboard by won revenue descending, then won count descending
        usort($leaderboard, function ($a, $b) {
            if ($b['won_revenue'] <=> $a['won_revenue']) {
                return $b['won_revenue'] <=> $a['won_revenue'];
            }
            return $b['won_count'] <=> $a['won_count'];
        });

        // Assign Rank Badges
        foreach ($leaderboard as $idx => &$item) {
            $rank = $idx + 1;
            $item['rank'] = $rank;
            $item['badge'] = match ($rank) {
                1 => ['label' => 'Top Closer', 'class' => 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300 border-amber-300'],
                2 => ['label' => 'Deal Master', 'class' => 'bg-indigo-100 text-indigo-800 dark:bg-indigo-950/60 dark:text-indigo-300 border-indigo-300'],
                3 => ['label' => 'Rising Star', 'class' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 border-emerald-300'],
                default => ['label' => "Rank #{$rank}", 'class' => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 border-slate-300'],
            };
        }
        unset($item);

        // Stage Distribution Funnel
        $stageBreakdown = [];
        foreach (LeadStatus::cases() as $st) {
            $matching = $leads->where('status', $st);
            $stageBreakdown[$st->value] = [
                'status' => $st,
                'count' => $matching->count(),
                'percentage' => $totalLeads > 0 ? round(($matching->count() / $totalLeads) * 100, 1) : 0,
                'value' => (float) $matching->sum('estimated_value'),
            ];
        }

        // Recent Activities
        $recentActivities = LeadActivity::with(['lead', 'user'])
            ->latest()
            ->limit(8)
            ->get();

        return [
            'total_leads' => $totalLeads,
            'active_leads' => $openLeads->count(),
            'won_deals' => $wonLeads->count(),
            'lost_deals' => $lostLeads->count(),
            'win_rate' => $winRate,
            'pipeline_value' => $pipelineValue,
            'weighted_pipeline_value' => $weightedPipelineValue,
            'won_revenue' => $wonRevenue,
            'avg_deal_size' => $avgDealSize,
            'leaderboard' => $leaderboard,
            'stage_breakdown' => $stageBreakdown,
            'recent_activities' => $recentActivities,
        ];
    }
}
