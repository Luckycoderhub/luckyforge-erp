<x-layouts.app title="Confidential Employee Grievance & Complaint Desk" :breadcrumbs="['HRMS' => route('hrms.dashboard'), 'Grievances' => '']">
    <div class="space-y-6" x-data="{
        showResolveModal: false,
        resolveTicketId: null,
        resolveTicketCode: '',
        resolveSubject: '',
        resolveStatus: 'in_review',
        resolveAssignedHr: '',
        resolveNotes: '',
        openResolve(id, code, subject, status, assignedHr, notes) {
            this.resolveTicketId = id;
            this.resolveTicketCode = code;
            this.resolveSubject = subject;
            this.resolveStatus = status;
            this.resolveAssignedHr = assignedHr || '';
            this.resolveNotes = notes || '';
            this.showResolveModal = true;
        }
    }">
        {{-- Secondary Nav Bar --}}
        @include('hrms.partials.subnav')

        {{-- Header Bar --}}
        <div class="theme-card p-5 rounded-2xl border shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-purple-500/20 to-indigo-500/20 text-purple-600 dark:text-purple-400 flex items-center justify-center font-bold text-xl border border-purple-500/30 shrink-0">
                    🛡️
                </div>
                <div>
                    <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100 flex items-center gap-2">
                        Confidential Grievance & Complaint Desk
                        <span class="text-xs px-2 py-0.5 rounded-full bg-indigo-500/10 text-indigo-500 border border-indigo-500/20 font-semibold">Protected Channel</span>
                    </h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Submit private workplace feedback, harassment concerns, and compensation discrepancies with end-to-end HR governance.
                    </p>
                </div>
            </div>

            <button type="button" onclick="document.getElementById('modal-submit-grievance').classList.remove('hidden')" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold bg-indigo-600 hover:bg-indigo-700 text-white shadow-xs transition-colors self-start md:self-auto cursor-pointer">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Submit Grievance Ticket</span>
            </button>
        </div>

        {{-- Overview Metrics --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="theme-card p-4 rounded-xl border">
                <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400 mb-1">
                    <span>Total Grievances</span>
                    <span class="text-indigo-500 font-bold">📋 Records</span>
                </div>
                <div class="text-2xl font-bold text-slate-900 dark:text-slate-100">
                    {{ $stats['total'] }}
                </div>
                <div class="text-[11px] text-slate-500 mt-1">
                    {{ $isHrManager ? 'All enterprise tickets' : 'Your submitted complaints' }}
                </div>
            </div>

            <div class="theme-card p-4 rounded-xl border">
                <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400 mb-1">
                    <span>Open / Awaiting Action</span>
                    <span class="text-amber-500 font-bold">⏳ Unassigned</span>
                </div>
                <div class="text-2xl font-bold text-amber-500">
                    {{ $stats['open'] }}
                </div>
                <div class="text-[11px] text-slate-500 mt-1">
                    Fresh tickets pending initial triage
                </div>
            </div>

            <div class="theme-card p-4 rounded-xl border">
                <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400 mb-1">
                    <span>Active Investigation</span>
                    <span class="text-cyan-500 font-bold">🔍 In Review</span>
                </div>
                <div class="text-2xl font-bold text-cyan-600 dark:text-cyan-400">
                    {{ $stats['in_review'] }}
                </div>
                <div class="text-[11px] text-slate-500 mt-1">
                    Under active HR committee review
                </div>
            </div>

            <div class="theme-card p-4 rounded-xl border">
                <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400 mb-1">
                    <span>Resolved & Closed</span>
                    <span class="text-emerald-500 font-bold">✓ Addressed</span>
                </div>
                <div class="text-2xl font-bold text-emerald-600 dark:text-emerald-400">
                    {{ $stats['resolved'] }}
                </div>
                <div class="text-[11px] text-slate-500 mt-1">
                    Closed with resolution notes
                </div>
            </div>
        </div>

        {{-- Filter Bar --}}
        <div class="theme-card p-4 rounded-2xl border">
            <form method="GET" action="{{ route('hrms.grievances.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Category</label>
                    <select name="category" class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                        <option value="">All Categories</option>
                        <option value="workplace" {{ request('category') === 'workplace' ? 'selected' : '' }}>Workplace Culture & Conduct</option>
                        <option value="payroll" {{ request('category') === 'payroll' ? 'selected' : '' }}>Payroll & Compensation</option>
                        <option value="harassment" {{ request('category') === 'harassment' ? 'selected' : '' }}>Harassment & Discrimination</option>
                        <option value="facilities" {{ request('category') === 'facilities' ? 'selected' : '' }}>Facilities & Hygiene</option>
                        <option value="policy" {{ request('category') === 'policy' ? 'selected' : '' }}>Company Policy</option>
                        <option value="other" {{ request('category') === 'other' ? 'selected' : '' }}>Other</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Status</label>
                    <select name="status" class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                        <option value="">All Statuses</option>
                        <option value="open" {{ request('status') === 'open' ? 'selected' : '' }}>Open</option>
                        <option value="in_review" {{ request('status') === 'in_review' ? 'selected' : '' }}>In Review</option>
                        <option value="resolved" {{ request('status') === 'resolved' ? 'selected' : '' }}>Resolved</option>
                        <option value="closed" {{ request('status') === 'closed' ? 'selected' : '' }}>Closed</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Priority</label>
                    <select name="priority" class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                        <option value="">All Priorities</option>
                        <option value="normal" {{ request('priority') === 'normal' ? 'selected' : '' }}>Normal</option>
                        <option value="urgent" {{ request('priority') === 'urgent' ? 'selected' : '' }}>Urgent Escalation</option>
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 px-4 py-2 rounded-lg text-xs font-semibold bg-indigo-600 hover:bg-indigo-700 text-white transition-colors cursor-pointer">
                        Filter Tickets
                    </button>
                    @if(request()->hasAny(['category', 'status', 'priority']))
                        <a href="{{ route('hrms.grievances.index') }}" class="px-3 py-2 rounded-lg text-xs font-semibold border hover:bg-slate-100 dark:hover:bg-slate-800">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- Grievances List --}}
        <div class="space-y-4">
            @forelse($grievances as $grievance)
                <div class="theme-card p-5 rounded-2xl border shadow-sm transition-all hover:border-indigo-500/40">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 border-b pb-3.5">
                        <div class="flex items-center gap-3">
                            <span class="font-mono text-xs font-bold px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-200">
                                {{ $grievance->ticket_number }}
                            </span>
                            <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                                {{ $grievance->subject }}
                            </h2>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $grievance->priorityBadgeClass() }}">
                                {{ ucfirst($grievance->priority) }}
                            </span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 capitalize">
                                {{ $grievance->category }}
                            </span>
                        </div>

                        <div class="flex items-center gap-3">
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $grievance->statusBadgeClass() }}">
                                ● {{ ucfirst(str_replace('_', ' ', $grievance->status)) }}
                            </span>
                            @if($isHrManager)
                                <button type="button" 
                                    @click="openResolve({{ $grievance->id }}, '{{ $grievance->ticket_number }}', '{{ addslashes($grievance->subject) }}', '{{ $grievance->status }}', '{{ $grievance->assigned_hr_id }}', '{{ addslashes($grievance->resolution_notes ?? '') }}')"
                                    class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-indigo-600 hover:bg-indigo-700 text-white cursor-pointer transition-colors">
                                    Manage Resolution &rarr;
                                </button>
                            @endif
                        </div>
                    </div>

                    <div class="pt-4 grid grid-cols-1 lg:grid-cols-3 gap-4 text-xs">
                        <div class="lg:col-span-2 space-y-2">
                            <div class="text-slate-700 dark:text-slate-300 leading-relaxed bg-slate-50/50 dark:bg-slate-800/20 p-3.5 rounded-xl border">
                                {{ $grievance->details }}
                            </div>

                            @if($grievance->resolution_notes)
                                <div class="p-3.5 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-800 dark:text-emerald-300">
                                    <div class="font-bold flex items-center gap-1.5 mb-1">
                                        <span>✓</span> HR Resolution & Action Taken:
                                    </div>
                                    <p class="text-xs leading-relaxed">{{ $grievance->resolution_notes }}</p>
                                    @if($grievance->resolved_at)
                                        <div class="text-[10px] text-emerald-600 dark:text-emerald-400 mt-1.5">
                                            Resolved on {{ $grievance->resolved_at->format('M d, Y H:i') }}
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <div class="p-3.5 rounded-xl border bg-slate-50/30 dark:bg-slate-900/20 space-y-2 text-[11px]">
                            <div>
                                <span class="text-slate-400">Filed By:</span>
                                @if($isHrManager && !$grievance->is_confidential)
                                    <span class="font-semibold text-slate-800 dark:text-slate-200">
                                        {{ $grievance->employee->full_name }} ({{ $grievance->employee->employee_code }})
                                    </span>
                                @else
                                    <span class="font-semibold text-indigo-600 dark:text-indigo-400">
                                        🔒 Confidential Employee
                                    </span>
                                @endif
                            </div>

                            <div>
                                <span class="text-slate-400">Date Logged:</span>
                                <span class="font-medium text-slate-700 dark:text-slate-300">
                                    {{ $grievance->created_at->format('M d, Y h:i A') }}
                                </span>
                            </div>

                            <div>
                                <span class="text-xs text-slate-500 dark:text-slate-400">Assigned Investigator:</span>
                                <span class="text-xs font-semibold text-slate-900 dark:text-slate-100">
                                    {{ $grievance->assignedHr?->name ?? 'Unassigned' }}
                                </span>
                            </div>

                            <div>
                                <span class="text-slate-400">Privacy Scope:</span>
                                <span class="font-semibold {{ $grievance->is_confidential ? 'text-purple-600 dark:text-purple-400' : 'text-slate-600' }}">
                                    {{ $grievance->is_confidential ? 'Strictly Confidential' : 'Standard Department' }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="theme-card p-12 rounded-2xl border text-center text-slate-400">
                    <div class="text-3xl mb-2">🛡️</div>
                    <p class="font-semibold text-slate-700 dark:text-slate-300">No grievance tickets recorded.</p>
                    <p class="text-xs text-slate-500 mt-1">Employees can submit workplace feedback and concerns at any time.</p>
                </div>
            @endforelse

            @if($grievances->hasPages())
                <div class="p-4 theme-card rounded-2xl border">
                    {{ $grievances->links() }}
                </div>
            @endif
        </div>

        {{-- Modal: HR Resolution Drawer --}}
        @if($isHrManager)
            <div x-show="showResolveModal"
                 x-cloak
                 id="modal-resolve-grievance"
                 class="fixed inset-0 z-50 overflow-y-auto p-4 sm:p-6 md:p-10 bg-slate-950/70 backdrop-blur-sm flex items-center justify-center"
                 @click.self="showResolveModal = false"
                 @keydown.escape.window="showResolveModal = false"
                 style="display: none;">
                <div class="theme-card max-w-lg w-full rounded-2xl border shadow-xl p-6 relative" @click.stop>
                    <button type="button" @click="showResolveModal = false" class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 text-lg cursor-pointer">&times;</button>
                    <h2 class="text-base font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2 mb-1">
                        <span>🛡️</span> Grievance Investigation & Resolution
                    </h2>
                    <p class="text-xs text-slate-500 mb-4" x-text="`Ticket: ${resolveTicketCode} — ${resolveSubject}`"></p>

                    <form :action="`{{ url('/hrms/grievances') }}/${resolveTicketId}/status`" method="POST" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Status Workflow *</label>
                                <select name="status" x-model="resolveStatus" required class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                                    <option value="open">Open (Unresolved)</option>
                                    <option value="in_review">In Review / Under Investigation</option>
                                    <option value="resolved">Resolved</option>
                                    <option value="closed">Closed</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Assign HR Officer</label>
                                <select name="assigned_hr_id" x-model="resolveAssignedHr" class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                                    <option value="">-- Select HR User --</option>
                                    @foreach($hrUsers as $hrUser)
                                        <option value="{{ $hrUser->id }}" :selected="resolveAssignedHr == '{{ $hrUser->id }}'">
                                            {{ $hrUser->name }} ({{ $hrUser->role_name ?? $hrUser->role }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">HR Resolution Notes & Actions Taken</label>
                            <textarea name="resolution_notes" x-model="resolveNotes" rows="4" placeholder="Detail interview findings, policy arbitration, or remediation actions taken..." class="w-full text-xs rounded-lg border theme-input px-3 py-2"></textarea>
                        </div>

                        <div class="flex justify-end gap-2 pt-3 border-t">
                            <button type="button" @click="showResolveModal = false" class="px-3 py-2 rounded-lg text-xs font-semibold border hover:bg-slate-100 dark:hover:bg-slate-800">Cancel</button>
                            <button type="submit" class="px-4 py-2 rounded-lg text-xs font-semibold bg-indigo-600 hover:bg-indigo-700 text-white">Save Investigation Update</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>

    {{-- Modal: Submit Grievance --}}
    <div id="modal-submit-grievance" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
        <div class="theme-card max-w-lg w-full rounded-2xl border shadow-xl p-6 relative">
            <button type="button" onclick="document.getElementById('modal-submit-grievance').classList.add('hidden')" class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 text-lg">&times;</button>
            <h2 class="text-base font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2 mb-1">
                <span>🛡️</span> Submit Confidential Grievance
            </h2>
            <p class="text-xs text-slate-500 mb-4">Your submission will be securely routed directly to designated HR officers.</p>

            <form method="POST" action="{{ route('hrms.grievances.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Subject / Complaint Summary *</label>
                    <input type="text" name="subject" placeholder="e.g. Inaccurate overtime computation in March payroll" required class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Category *</label>
                        <select name="category" required class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                            <option value="workplace">Workplace Culture & Conduct</option>
                            <option value="payroll">Payroll & Compensation</option>
                            <option value="harassment">Harassment & Discrimination</option>
                            <option value="facilities">Facilities & Safety</option>
                            <option value="policy">Company Policy</option>
                            <option value="other">Other</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Priority Level *</label>
                        <select name="priority" required class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                            <option value="normal">Normal Priority</option>
                            <option value="urgent">Urgent Escalation</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Detailed Description & Evidence *</label>
                    <textarea name="details" rows="4" placeholder="Describe the incident, dates, people involved, or background information in detail..." required class="w-full text-xs rounded-lg border theme-input px-3 py-2"></textarea>
                </div>

                <div class="flex items-center gap-2 pt-2">
                    <input type="checkbox" name="is_confidential" id="is_confidential" value="1" checked class="rounded border-slate-300 text-indigo-600">
                    <label for="is_confidential" class="text-xs text-slate-700 dark:text-slate-300 font-medium">Keep my identity strictly confidential from general line managers</label>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t">
                    <button type="button" onclick="document.getElementById('modal-submit-grievance').classList.add('hidden')" class="px-3 py-2 rounded-lg text-xs font-semibold border hover:bg-slate-100 dark:hover:bg-slate-800">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-lg text-xs font-semibold bg-indigo-600 hover:bg-indigo-700 text-white">Submit Ticket</button>
                </div>
            </form>
        </div>
    </div>
</x-layouts.app>
