<?php

namespace App\Http\Controllers;

use App\Enums\PartnerType;
use App\Enums\TaskStatus;
use App\Models\Partner;
use App\Models\Project;
use App\Models\ProjectMilestone;
use App\Models\ProjectTask;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function __construct(
        protected ProjectService $projectService
    ) {}

    /**
     * Display paginated project registry.
     */
    public function index(Request $request): View
    {
        $query = Project::with(['customer', 'manager', 'tasks', 'expenses'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('project_number', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$search}%"));
            });
        }

        $projects = $query->paginate(12)->withQueryString();

        return view('projects.index', compact('projects'));
    }

    /**
     * Render project creation form.
     */
    public function create(): View
    {
        abort_unless(auth()->user()->can('projects.manage') || auth()->user()->isAdmin(), 403, 'Unauthorized to manage projects.');

        $clients = Partner::whereIn('type', [PartnerType::CUSTOMER->value, PartnerType::BOTH->value])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $managers = User::orderBy('name')->get();

        return view('projects.create', compact('clients', 'managers'));
    }

    /**
     * Store new project.
     */
    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->can('projects.manage') || auth()->user()->isAdmin(), 403, 'Unauthorized to manage projects.');

        $validated = $request->validate([
            'project_number' => ['required', 'string', 'max:64', 'unique:projects,project_number'],
            'name' => ['required', 'string', 'max:255'],
            'customer_id' => ['nullable', 'exists:partners,id'],
            'manager_id' => ['nullable', 'exists:users,id'],
            'priority' => ['required', 'in:low,medium,high,urgent'],
            'budget' => ['required', 'numeric', 'min:0'],
            'start_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $project = $this->projectService->createProject($validated);

            return redirect()->route('projects.show', $project->id)
                ->with('success', "Project [{$project->project_number}] created successfully.");
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Display detailed project cockpit workspace.
     */
    public function show(int $id): View
    {
        $project = Project::with([
            'customer',
            'manager',
            'members',
            'milestones.tasks',
            'tasks.assignee',
            'tasks.subtasks',
            'expenses.recorder',
        ])->findOrFail($id);

        $teamMembers = User::orderBy('name')->get();

        return view('projects.show', compact('project', 'teamMembers'));
    }

    /**
     * Store a new milestone for the project.
     */
    public function storeMilestone(Request $request, int $id): RedirectResponse
    {
        abort_unless(auth()->user()->can('projects.manage') || auth()->user()->isAdmin(), 403, 'Unauthorized to manage projects.');

        $project = Project::findOrFail($id);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->projectService->createMilestone(
                project: $project,
                title: $validated['title'],
                dueDate: $validated['due_date'] ?? null,
                notes: $validated['notes'] ?? null
            );

            return back()->with('success', 'Milestone added successfully.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Mark a milestone as reached.
     */
    public function reachMilestone(int $id, int $milestoneId): RedirectResponse
    {
        abort_unless(auth()->user()->can('projects.manage') || auth()->user()->isAdmin(), 403, 'Unauthorized to manage projects.');

        $project = Project::findOrFail($id);
        $milestone = ProjectMilestone::where('project_id', $project->id)->findOrFail($milestoneId);

        try {
            $this->projectService->reachMilestone($milestone);

            return back()->with('success', "Milestone [{$milestone->title}] marked as reached.");
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Store a new task or subtask.
     */
    public function storeTask(Request $request, int $id): RedirectResponse
    {
        abort_unless(auth()->user()->can('projects.manage') || auth()->user()->isAdmin(), 403, 'Unauthorized to manage projects.');

        $project = Project::findOrFail($id);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'milestone_id' => ['nullable', 'exists:project_milestones,id'],
            'parent_id' => ['nullable', 'exists:project_tasks,id'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'priority' => ['required', 'in:low,medium,high,urgent'],
            'estimated_hours' => ['nullable', 'numeric', 'min:0'],
            'due_date' => ['nullable', 'date'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->projectService->createTask($project, $validated);

            return back()->with('success', 'Task added to project backlog.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Update task progress and log actual hours.
     */
    public function updateTaskStatus(Request $request, int $id, int $taskId): RedirectResponse
    {
        abort_unless(auth()->user()->can('projects.manage') || auth()->user()->isAdmin(), 403, 'Unauthorized to manage projects.');

        $project = Project::findOrFail($id);
        $task = ProjectTask::where('project_id', $project->id)->findOrFail($taskId);

        $validated = $request->validate([
            'status' => ['required', 'in:todo,in_progress,review,done,cancelled'],
            'logged_hours' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $this->projectService->updateTaskProgress(
                task: $task,
                status: TaskStatus::from($validated['status']),
                actualHours: (float) ($validated['logged_hours'] ?? 0.0)
            );

            return back()->with('success', "Task [{$task->title}] status updated to {$task->fresh()->status->label()}.");
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Record direct cost expense against the project.
     */
    public function storeExpense(Request $request, int $id): RedirectResponse
    {
        abort_unless(auth()->user()->can('projects.expense.log') || auth()->user()->isAdmin(), 403, 'Unauthorized to log project expenses.');

        $project = Project::findOrFail($id);

        $validated = $request->validate([
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'expense_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->projectService->recordExpense(
                project: $project,
                description: $validated['description'],
                amount: (float) $validated['amount'],
                expenseDate: $validated['expense_date'],
                recordedBy: auth()->user() ?? $project->manager,
                notes: $validated['notes'] ?? null
            );

            return back()->with('success', 'Project expense recorded against budget.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
