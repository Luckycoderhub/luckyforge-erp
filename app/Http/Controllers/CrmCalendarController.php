<?php

namespace App\Http\Controllers;

use App\Enums\LeadActivityType;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CrmCalendarController extends Controller
{
    /**
     * Interactive Sales & Deal Velocity Calendar Dashboard.
     */
    public function index(Request $request): View
    {
        $user = auth()->user();
        $canViewAllReps = $user->can('crm.lead.view_all') || $user->isAdmin();

        // 1. Sales Representatives list for the filter bar
        $salesReps = $canViewAllReps
            ? User::where(function ($q) {
                $q->where('role', 'sales_rep')
                  ->orWhere('role', 'admin')
                  ->orWhere('role', 'sales_manager')
                  ->orWhereHas('roles', fn ($rq) => $rq->whereIn('slug', ['sales_rep', 'admin', 'sales_manager']));
            })->orderBy('name')->get()
            : collect([$user]);

        // 2. Bento Header Metric Badges
        // Metric 1: Scheduled Demos This Month
        $demosQuery = LeadActivity::whereBetween('scheduled_at', [
            now()->startOfMonth(),
            now()->endOfMonth(),
        ])->where(function ($q) {
            $q->whereIn('activity_type', ['demo', 'demo_scheduled'])
              ->orWhere('description', 'like', '%demo%');
        });
        if (!$canViewAllReps) {
            $demosQuery->where('user_id', $user->id);
        }
        $scheduledDemosMonth = $demosQuery->count();

        // Metric 2: Meetings Due This Week
        $meetingsQuery = LeadActivity::whereBetween('scheduled_at', [
            now()->startOfWeek(),
            now()->endOfWeek(),
        ])->whereIn('activity_type', ['meeting', 'call', 'site_visit']);
        if (!$canViewAllReps) {
            $meetingsQuery->where('user_id', $user->id);
        }
        $meetingsDueWeek = $meetingsQuery->count();

        // Metric 3: Expected Pipeline Value Closing (₹)
        $pipelineValueQuery = Lead::forUser($user)
            ->whereNotIn('status', ['won', 'lost'])
            ->whereNotNull('expected_close_date')
            ->whereBetween('expected_close_date', [
                now()->startOfMonth(),
                now()->endOfMonth(),
            ]);
        $expectedPipelineValue = (float) $pipelineValueQuery->sum('estimated_value');

        return view('crm.calendar.index', compact(
            'salesReps',
            'scheduledDemosMonth',
            'meetingsDueWeek',
            'expectedPipelineValue',
            'canViewAllReps'
        ));
    }

    /**
     * JSON event feed formatted for FullCalendar v6.
     */
    public function events(Request $request): JsonResponse
    {
        $user = auth()->user();
        $canViewAll = $user->can('crm.lead.view_all') || $user->isAdmin();
        $repId = $canViewAll && $request->filled('rep_id') ? (int) $request->input('rep_id') : null;

        // Parse time bounds
        $start = $request->filled('start')
            ? Carbon::parse($request->input('start'))->startOfDay()
            : now()->startOfMonth()->subDays(7);
        $end = $request->filled('end')
            ? Carbon::parse($request->input('end'))->endOfDay()
            : now()->endOfMonth()->addDays(7);

        $typeFilter = $request->filled('type') ? strtolower($request->input('type')) : null;

        // DATA LAYER 1: Scheduled Activities (lead_activities)
        if ($typeFilter === 'deal') {
            $activityEvents = collect();
        } else {
            $activitiesQuery = LeadActivity::with(['lead.assignedTo', 'lead.partner', 'lead.convertedPartner', 'user'])
                ->whereBetween('scheduled_at', [$start, $end]);

            if ($canViewAll) {
                if ($repId) {
                    $activitiesQuery->where('user_id', $repId);
                }
            } else {
                $activitiesQuery->where('user_id', $user->id);
            }

            if ($typeFilter) {
                if ($typeFilter === 'demo') {
                    $activitiesQuery->where(function ($q) {
                        $q->whereIn('activity_type', ['demo', 'demo_scheduled'])
                          ->orWhere('description', 'like', '%demo%');
                    });
                } else {
                    $activitiesQuery->where('activity_type', $typeFilter);
                }
            }

            $activities = $activitiesQuery->get();

            $activityEvents = $activities->map(function (LeadActivity $act) {
                $type = is_object($act->activity_type) ? $act->activity_type->value : (string) $act->activity_type;

                $bgColor = match (strtolower($type)) {
                    'meeting' => '#0284c7', // Sky Blue
                    'call' => '#059669',    // Emerald
                    'demo', 'demo_scheduled' => '#9333ea', // Purple
                    'site_visit' => '#d97706', // Amber
                    default => '#475569',
                };

                $companyName = $act->lead?->company_name ?? 'Client Activity';
                $statusVal = $act->lead?->status instanceof \BackedEnum
                    ? $act->lead->status->value
                    : (string) ($act->lead?->status ?? 'new');

                return [
                    'id' => 'activity_' . $act->id,
                    'title' => "[{$type}] " . $companyName,
                    'start' => $act->scheduled_at->toIso8601String(),
                    'allDay' => false,
                    'backgroundColor' => $bgColor,
                    'borderColor' => $bgColor,
                    'textColor' => '#ffffff',
                    'extendedProps' => [
                        'itemType' => 'activity',
                        'type' => strtolower($type),
                        'is_deal' => false,
                        'isDeal' => false,
                        'activityId' => $act->id,
                        'leadId' => $act->lead_id,
                        'lead_id' => $act->lead_id,
                        'leadNumber' => $act->lead?->lead_number ?? '',
                        'lead_number' => $act->lead?->lead_number ?? '',
                        'companyName' => $companyName,
                        'company_name' => $companyName,
                        'contactName' => $act->lead?->contact_name ?? '',
                        'contact_name' => $act->lead?->contact_name ?? '',
                        'partnerName' => $act->lead?->associated_partner?->name,
                        'partnerId' => $act->lead?->associated_partner?->id,
                        'partnerUrl' => $act->lead?->associated_partner ? route('master-data.partners.show', $act->lead->associated_partner->id) : null,
                        'phone' => $act->lead?->phone ?? '',
                        'email' => $act->lead?->email ?? '',
                        'status' => $statusVal,
                        'statusLabel' => $act->lead?->status_label ?? ucfirst($statusVal),
                        'repName' => $act->user?->name ?? ($act->lead?->assignedTo?->name ?? 'Unassigned'),
                        'rep_name' => $act->user?->name ?? ($act->lead?->assignedTo?->name ?? 'Unassigned'),
                        'repId' => $act->user_id,
                        'activityType' => $type,
                        'activityLabel' => is_object($act->activity_type) && method_exists($act->activity_type, 'label')
                            ? $act->activity_type->label()
                            : ucfirst($type),
                        'notes' => $act->description ?? '',
                        'description' => $act->description ?? '',
                        'completedAt' => $act->completed_at ? $act->completed_at->format('d M Y, h:i A') : null,
                        'scheduledAtFormatted' => $act->scheduled_at ? $act->scheduled_at->format('Y-m-d\TH:i') : '',
                        'scheduledAtHuman' => $act->scheduled_at ? $act->scheduled_at->format('d M Y, h:i A') : '',
                        'leadUrl' => $act->lead_id ? route('crm.leads.show', $act->lead_id) : '#',
                    ],
                ];
            });
        }

        // DATA LAYER 2: Deal Closing Milestones (leads)
        if ($typeFilter && $typeFilter !== 'deal') {
            $dealEvents = collect();
        } else {
            $dealsQuery = Lead::forUser($user)
                ->with(['assignedTo', 'partner', 'convertedPartner'])
                ->whereNotNull('expected_close_date')
                ->whereBetween('expected_close_date', [$start->toDateString(), $end->toDateString()])
                ->whereNotIn('status', ['won', 'lost']);

            if ($canViewAll && $repId) {
                $dealsQuery->where('assigned_to_id', $repId);
            }

            $deals = $dealsQuery->get();

        $dealEvents = $deals->map(function (Lead $lead) {
            $statusVal = $lead->status instanceof \BackedEnum
                ? $lead->status->value
                : (string) $lead->status;

            return [
                'id' => 'deal_' . $lead->id,
                'title' => '💰 Close Target: ' . $lead->company_name . ' (₹' . number_format($lead->estimated_value, 0) . ')',
                'start' => $lead->expected_close_date->toDateString(),
                'allDay' => true,
                'backgroundColor' => '#b45309', // Gold/Bronze
                'borderColor' => '#f59e0b',
                'textColor' => '#ffffff',
                'extendedProps' => [
                    'itemType' => 'deal',
                    'type' => 'deal',
                    'is_deal' => true,
                    'isDeal' => true,
                    'dealId' => $lead->id,
                    'leadId' => $lead->id,
                    'lead_id' => $lead->id,
                    'leadNumber' => $lead->lead_number,
                    'lead_number' => $lead->lead_number,
                    'companyName' => $lead->company_name,
                    'company_name' => $lead->company_name,
                    'contactName' => $lead->contact_name,
                    'contact_name' => $lead->contact_name,
                    'partnerName' => $lead->associated_partner?->name,
                    'partnerId' => $lead->associated_partner?->id,
                    'partnerUrl' => $lead->associated_partner ? route('master-data.partners.show', $lead->associated_partner->id) : null,
                    'phone' => $lead->phone ?? '',
                    'email' => $lead->email ?? '',
                    'status' => $statusVal,
                    'statusLabel' => $lead->status_label,
                    'dealValue' => (float) $lead->estimated_value,
                    'estimated_value' => (float) $lead->estimated_value,
                    'dealValueFormatted' => '₹' . number_format($lead->estimated_value, 2),
                    'probability' => (int) $lead->probability_percent,
                    'repName' => $lead->assignedTo?->name ?? 'Unassigned',
                    'rep_name' => $lead->assignedTo?->name ?? 'Unassigned',
                    'repId' => $lead->assigned_to_id,
                    'notes' => $lead->notes ?? '',
                    'description' => $lead->notes ?? '',
                    'scheduledAtFormatted' => $lead->expected_close_date ? $lead->expected_close_date->toDateString() : '',
                    'scheduledAtHuman' => $lead->expected_close_date ? $lead->expected_close_date->format('d M Y') : '',
                    'leadUrl' => route('crm.leads.show', $lead->id),
                ],
            ];
        });
        }

        return response()->json($activityEvents->concat($dealEvents)->values());
    }

    /**
     * Reschedule Lead Activity or Lead Expected Close Date.
     */
    public function reschedule(Request $request, string|int $id): JsonResponse
    {
        abort_unless(auth()->user()->can('crm.activity.manage'), 403, 'Unauthorized to reschedule commercial activities.');

        $request->validate([
            'scheduled_at' => 'required',
        ]);

        $idStr = (string) $id;
        $isDeal = str_starts_with($idStr, 'deal_') || $request->input('type') === 'deal';

        if ($isDeal) {
            $leadId = (int) str_replace('deal_', '', $idStr);
            $lead = Lead::forUser(auth()->user())->findOrFail($leadId);

            $oldDate = $lead->expected_close_date ? $lead->expected_close_date->format('d M Y') : 'none';
            $parsedDate = Carbon::parse($request->input('scheduled_at'))->toDateString();
            $lead->update(['expected_close_date' => $parsedDate]);

            LeadActivity::create([
                'lead_id' => $lead->id,
                'user_id' => auth()->id(),
                'activity_type' => LeadActivityType::NOTE->value,
                'description' => "Deal target close date rescheduled from {$oldDate} to " . Carbon::parse($parsedDate)->format('d M Y') . " via Calendar.",
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Expected close date rescheduled to ' . Carbon::parse($parsedDate)->format('d M Y'),
            ]);
        }

        // Otherwise handle scheduled activity
        $activityId = (int) str_replace('activity_', '', $idStr);
        $actQuery = LeadActivity::where('id', $activityId);

        if (!auth()->user()->can('crm.lead.view_all') && !auth()->user()->isAdmin()) {
            $actQuery->where('user_id', auth()->id());
        }

        $activity = $actQuery->firstOrFail();
        $oldTime = $activity->scheduled_at ? $activity->scheduled_at->format('d M Y, h:i A') : 'none';
        $newTime = Carbon::parse($request->input('scheduled_at'));
        $activity->update(['scheduled_at' => $newTime]);

        $typeVal = is_object($activity->activity_type) ? $activity->activity_type->value : (string) $activity->activity_type;

        LeadActivity::create([
            'lead_id' => $activity->lead_id,
            'user_id' => auth()->id(),
            'activity_type' => LeadActivityType::NOTE->value,
            'description' => "Activity [{$typeVal}] rescheduled from {$oldTime} to " . $newTime->format('d M Y, h:i A') . " via Calendar.",
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Activity successfully rescheduled to ' . $newTime->format('d M Y, h:i A'),
        ]);
    }

    /**
     * Quick-log completion of an activity with optional note.
     */
    public function completeActivity(Request $request, string|int $id): JsonResponse
    {
        abort_unless(auth()->user()->can('crm.activity.manage'), 403, 'Unauthorized to complete commercial activities.');

        $activityId = (int) str_replace('activity_', '', (string) $id);
        $actQuery = LeadActivity::where('id', $activityId);

        if (!auth()->user()->can('crm.lead.view_all') && !auth()->user()->isAdmin()) {
            $actQuery->where('user_id', auth()->id());
        }

        $activity = $actQuery->firstOrFail();
        $activity->update(['completed_at' => now()]);

        if ($request->filled('note')) {
            LeadActivity::create([
                'lead_id' => $activity->lead_id,
                'user_id' => auth()->id(),
                'activity_type' => LeadActivityType::NOTE->value,
                'description' => 'Completed activity note: ' . $request->input('note'),
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Activity marked as completed successfully.',
        ]);
    }
}
