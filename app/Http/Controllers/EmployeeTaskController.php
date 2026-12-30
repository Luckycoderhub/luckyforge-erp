<?php

namespace App\Http\Controllers;

use App\Enums\EmployeeTaskPriority;
use App\Enums\EmployeeTaskStatus;
use App\Models\Employee;
use App\Models\EmployeeTask;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmployeeTaskController extends Controller
{
    /**
     * Interactive Employee Task Delegation Kanban Board.
     */
    public function index(Request $request): View
    {
        abort_unless(
            auth()->user()->can('hrms.tasks.manage') || auth()->user()->can('hrms.view') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to access task delegation board.'
        );

        $query = EmployeeTask::with(['assignedTo.department', 'assignedBy'])->latest();

        if ($request->filled('assigned_to_id')) {
            $query->where('assigned_to_id', $request->assigned_to_id);
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('task_code', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $allTasks = $query->get();

        $columns = [
            'todo' => [
                'label' => 'To-Do',
                'color' => '#64748b',
                'items' => $allTasks->where('status', EmployeeTaskStatus::TODO),
            ],
            'in_progress' => [
                'label' => 'In Progress',
                'color' => '#f59e0b',
                'items' => $allTasks->where('status', EmployeeTaskStatus::IN_PROGRESS),
            ],
            'review' => [
                'label' => 'Review / QA',
                'color' => '#8b5cf6',
                'items' => $allTasks->where('status', EmployeeTaskStatus::REVIEW),
            ],
            'completed' => [
                'label' => 'Completed',
                'color' => '#10b981',
                'items' => $allTasks->where('status', EmployeeTaskStatus::COMPLETED),
            ],
        ];

        $employees = Employee::active()->with('department')->orderBy('first_name')->get();
        $priorities = EmployeeTaskPriority::cases();
        $statuses = EmployeeTaskStatus::cases();

        return view('hrms.tasks.index', compact('columns', 'employees', 'priorities', 'statuses', 'allTasks'));
    }

    /**
     * Delegate new task.
     */
    public function store(Request $request): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('hrms.tasks.manage') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to create or delegate tasks.'
        );

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'assigned_to_id' => ['required', 'exists:employees,id'],
            'priority' => ['required', 'in:low,medium,high,urgent'],
            'status' => ['required', 'in:todo,in_progress,review,completed'],
            'due_date' => ['nullable', 'date'],
            'estimated_hours' => ['required', 'numeric', 'min:0.25', 'max:500'],
        ]);

        $validated['assigned_by_id'] = auth()->id();
        if ($validated['status'] === 'completed') {
            $validated['completed_at'] = now();
        }

        $task = EmployeeTask::create($validated);

        return back()->with('success', "Task [{$task->task_code}] delegated to {$task->assignedTo->full_name}.");
    }

    /**
     * Self-assign a new task by an employee.
     */
    public function storeSelf(Request $request): RedirectResponse
    {
        $user = auth()->user();
        abort_unless(
            $user->can('hrms.workspace') || $user->can('hrms.view') || $user->isAdmin(),
            403,
            'Unauthorized to self-assign tasks.'
        );

        $employee = $user->employee ?? app(\App\Services\HrmsService::class)->ensureEmployeeForUser($user);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'priority' => ['required', 'in:low,medium,high,urgent'],
            'status' => ['required', 'in:todo,in_progress,review,completed'],
            'due_date' => ['nullable', 'date'],
            'estimated_hours' => ['required', 'numeric', 'min:0.25', 'max:500'],
        ]);

        $validated['assigned_to_id'] = $employee->id;
        $validated['assigned_by_id'] = $user->id;
        if ($validated['status'] === 'completed') {
            $validated['completed_at'] = now();
        }

        $task = EmployeeTask::create($validated);

        return back()->with('success', "Self-assigned task [{$task->task_code}] logged successfully.");
    }

    /**
     * Update task status (AJAX / Drag & Drop or button progression).
     */
    public function updateStatus(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $task = EmployeeTask::findOrFail($id);
        $user = auth()->user();

        // Authorized if can manage tasks or is the assigned employee
        $isAssignee = $user->employee && $user->employee->id === $task->assigned_to_id;
        abort_unless(
            $user->can('hrms.tasks.manage') || $user->isAdmin() || $isAssignee,
            403,
            'Unauthorized to update this task.'
        );

        $validated = $request->validate([
            'status' => ['required', 'in:todo,in_progress,review,completed'],
            'actual_hours' => ['nullable', 'numeric', 'min:0'],
        ]);

        $newStatus = EmployeeTaskStatus::from($validated['status']);
        $updateData = ['status' => $newStatus];

        if ($newStatus === EmployeeTaskStatus::COMPLETED && !$task->completed_at) {
            $updateData['completed_at'] = now();
        } elseif ($newStatus !== EmployeeTaskStatus::COMPLETED) {
            $updateData['completed_at'] = null;
        }

        if (isset($validated['actual_hours'])) {
            $updateData['actual_hours'] = (float) $validated['actual_hours'];
        }

        $task->update($updateData);

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Task {$task->task_code} moved to {$newStatus->label()}.",
                'task' => $task->fresh(['assignedTo', 'assignedBy']),
                'status' => $task->status->value,
                'status_label' => $task->status->label(),
            ]);
        }

        return back()->with('success', "Task [{$task->task_code}] moved to {$newStatus->label()}.");
    }

    /**
     * Delete task.
     */
    public function destroy(int $id): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('hrms.tasks.manage') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to delete tasks.'
        );

        $task = EmployeeTask::findOrFail($id);
        $code = $task->task_code;
        $task->delete();

        return back()->with('success', "Task [{$code}] removed.");
    }
}
