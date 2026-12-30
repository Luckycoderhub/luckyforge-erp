<x-layouts.app title="Workforce Leave & Time-Off Management" :breadcrumbs="['HRMS' => route('hrms.dashboard'), 'Leaves' => '']">
    <div class="space-y-5" x-data="{
        activeTab: '{{ $isManager && $pendingQueue->count() > 0 ? 'approvals' : 'my_leaves' }}',
        approveLeaveId: null,
        approveLeaveCode: '',
        rejectLeaveId: null,
        rejectLeaveCode: '',
        openApproveModal(id, code) {
            this.approveLeaveId = id;
            this.approveLeaveCode = code;
            document.getElementById('modal-approve-leave').classList.remove('hidden');
        },
        openRejectModal(id, code) {
            this.rejectLeaveId = id;
            this.rejectLeaveCode = code;
            document.getElementById('modal-reject-leave').classList.remove('hidden');
        }
    }">
        {{-- Secondary Nav Bar --}}
        @include('hrms.partials.subnav')

        {{-- Header Bar --}}
        <div class="theme-card p-5 rounded-2xl border shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-teal-500/20 to-indigo-500/20 text-teal-600 dark:text-teal-400 flex items-center justify-center font-bold text-xl border border-teal-500/30 shrink-0">
                    🌴
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-lg font-bold text-slate-900 dark:text-slate-100">Leave Management &amp; Time-Off System</h1>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-teal-500/15 text-teal-700 dark:text-teal-400 border border-teal-500/30">
                            {{ $leaveTypes->count() }} Active Policies
                        </span>
                    </div>
                    <p class="text-xs theme-muted mt-0.5">
                        Statutory leave allocations, employee self-service time-off requests, and supervisor governance queue.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <button type="button" onclick="document.getElementById('modal-apply-leave').classList.remove('hidden')"
                        class="inline-flex items-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-4 py-2 rounded-lg text-xs shadow-xs transition-colors cursor-pointer">
                    <span>+ Apply for Leave</span>
                </button>
            </div>
        </div>

        {{-- Top Bento Statistics --}}
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            {{-- Card 1: Paid Leave Balance --}}
            <div class="theme-card p-4 rounded-xl border shadow-2xs space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-semibold uppercase tracking-wider theme-muted">Paid Leave (PL)</span>
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                </div>
                <div class="flex items-baseline justify-between">
                    <span class="text-2xl font-bold font-mono text-emerald-600 dark:text-emerald-400">
                        {{ number_format($stats['my_remaining_pl'], 1) }}
                    </span>
                    <span class="text-xs theme-muted">days remaining</span>
                </div>
                <div class="text-[11px] theme-muted flex items-center justify-between pt-1 border-t border-inherit">
                    <span>Yearly Quota: 12.0</span>
                    <span class="text-emerald-600 font-semibold font-mono">100% Paid</span>
                </div>
            </div>

            {{-- Card 2: Casual Leave Balance --}}
            <div class="theme-card p-4 rounded-xl border shadow-2xs space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-semibold uppercase tracking-wider theme-muted">Casual Leave (CL)</span>
                    <span class="w-2.5 h-2.5 rounded-full bg-indigo-500"></span>
                </div>
                <div class="flex items-baseline justify-between">
                    <span class="text-2xl font-bold font-mono text-indigo-600 dark:text-indigo-400">
                        {{ number_format($stats['my_remaining_cl'], 1) }}
                    </span>
                    <span class="text-xs theme-muted">days remaining</span>
                </div>
                <div class="text-[11px] theme-muted flex items-center justify-between pt-1 border-t border-inherit">
                    <span>Yearly Quota: 8.0</span>
                    <span class="text-indigo-600 font-semibold font-mono">Short Notice</span>
                </div>
            </div>

            {{-- Card 3: Sick Leave Balance --}}
            <div class="theme-card p-4 rounded-xl border shadow-2xs space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-semibold uppercase tracking-wider theme-muted">Sick / Medical (SL)</span>
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                </div>
                <div class="flex items-baseline justify-between">
                    <span class="text-2xl font-bold font-mono text-amber-600 dark:text-amber-400">
                        {{ number_format($stats['my_remaining_sl'], 1) }}
                    </span>
                    <span class="text-xs theme-muted">days remaining</span>
                </div>
                <div class="text-[11px] theme-muted flex items-center justify-between pt-1 border-t border-inherit">
                    <span>Yearly Quota: 10.0</span>
                    <span class="text-amber-600 font-semibold font-mono">Medical Cert</span>
                </div>
            </div>

            {{-- Card 4: Governance Metrics --}}
            <div class="theme-card p-4 rounded-xl border shadow-2xs space-y-2 bg-gradient-to-br from-indigo-500/5 to-purple-500/5">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-semibold uppercase tracking-wider theme-muted">Pending Authorization</span>
                    <span class="w-2.5 h-2.5 rounded-full {{ $stats['pending_count'] > 0 ? 'bg-amber-500 animate-pulse' : 'bg-slate-400' }}"></span>
                </div>
                <div class="flex items-baseline justify-between">
                    <span class="text-2xl font-bold font-mono text-slate-900 dark:text-slate-100">
                        {{ $stats['pending_count'] }}
                    </span>
                    <span class="text-xs font-semibold {{ $stats['pending_count'] > 0 ? 'text-amber-600 dark:text-amber-400' : 'theme-muted' }}">
                        in queue
                    </span>
                </div>
                <div class="text-[11px] theme-muted flex items-center justify-between pt-1 border-t border-inherit">
                    <span>Approved This Month:</span>
                    <span class="font-bold text-slate-800 dark:text-slate-200 font-mono">{{ $stats['approved_this_month'] }}</span>
                </div>
            </div>
        </div>

        {{-- Navigation Tabs --}}
        <div class="flex items-center gap-3 border-b border-inherit">
            @if($isManager)
                <button type="button" @click="activeTab = 'approvals'"
                        class="pb-2 text-xs font-bold transition-colors cursor-pointer border-b-2 flex items-center gap-1.5"
                        :class="activeTab === 'approvals' ? 'border-indigo-600 text-indigo-600 dark:border-indigo-400 dark:text-indigo-400' : 'border-transparent theme-muted hover:text-slate-900 dark:hover:text-slate-200'">
                    <span>Pending Approvals Queue</span>
                    @if($pendingQueue->count() > 0)
                        <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-amber-500/20 text-amber-700 dark:text-amber-400 font-mono font-bold">
                            {{ $pendingQueue->count() }}
                        </span>
                    @endif
                </button>
            @endif

            <button type="button" @click="activeTab = 'my_leaves'"
                    class="pb-2 text-xs font-bold transition-colors cursor-pointer border-b-2 flex items-center gap-1.5"
                    :class="activeTab === 'my_leaves' ? 'border-indigo-600 text-indigo-600 dark:border-indigo-400 dark:text-indigo-400' : 'border-transparent theme-muted hover:text-slate-900 dark:hover:text-slate-200'">
                <span>My Time-Off Applications</span>
            </button>

            @if($isManager)
                <button type="button" @click="activeTab = 'all_leaves'"
                        class="pb-2 text-xs font-bold transition-colors cursor-pointer border-b-2 flex items-center gap-1.5"
                        :class="activeTab === 'all_leaves' ? 'border-indigo-600 text-indigo-600 dark:border-indigo-400 dark:text-indigo-400' : 'border-transparent theme-muted hover:text-slate-900 dark:hover:text-slate-200'">
                    <span>Company Leave Register</span>
                </button>
            @endif
        </div>

        {{-- TAB 1: Pending Approvals Queue (Managers) --}}
        @if($isManager)
            <div x-show="activeTab === 'approvals'" class="space-y-4">
                <div class="theme-card rounded-2xl border shadow-sm overflow-hidden">
                    <div class="p-4 border-b border-inherit flex items-center justify-between">
                        <div>
                            <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">Supervisory Authorization Queue</h2>
                            <p class="text-xs theme-muted">Review, approve, or reject employee leave requests with audit notes.</p>
                        </div>
                        <span class="text-xs font-mono font-bold px-2.5 py-1 rounded-full bg-amber-500/10 text-amber-600 border border-amber-500/20">
                            {{ $pendingQueue->count() }} Pending Review
                        </span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-inherit text-left text-xs">
                            <thead>
                                <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                                    <th class="py-3 px-4">Request Code</th>
                                    <th class="py-3 px-4">Employee</th>
                                    <th class="py-3 px-4">Policy Type</th>
                                    <th class="py-3 px-4">Duration</th>
                                    <th class="py-3 px-4 text-center">Days</th>
                                    <th class="py-3 px-4">Reason / Notes</th>
                                    <th class="py-3 px-4 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-inherit">
                                @forelse($pendingQueue as $req)
                                    <tr class="hover:bg-slate-500/5 dark:hover:bg-white/5 transition-colors">
                                        <td class="py-3 px-4 font-mono font-bold text-indigo-600 dark:text-indigo-400">
                                            {{ $req->request_code }}
                                        </td>
                                        <td class="py-3 px-4">
                                            <div class="font-semibold text-slate-900 dark:text-slate-100">
                                                {{ $req->employee->full_name }}
                                            </div>
                                            <div class="text-[10px] theme-muted font-mono">
                                                {{ $req->employee->employee_code }} • {{ $req->employee->department->code ?? 'GEN' }}
                                            </div>
                                        </td>
                                        <td class="py-3 px-4">
                                            <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[11px] font-semibold border"
                                                  style="background-color: {{ $req->leaveType->color }}15; color: {{ $req->leaveType->color }}; border-color: {{ $req->leaveType->color }}40;">
                                                <span class="w-1.5 h-1.5 rounded-full" style="background-color: {{ $req->leaveType->color }}"></span>
                                                {{ $req->leaveType->name }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 font-mono text-slate-800 dark:text-slate-200">
                                            {{ $req->start_date->format('d-M-Y') }} <span class="theme-muted">to</span> {{ $req->end_date->format('d-M-Y') }}
                                        </td>
                                        <td class="py-3 px-4 text-center font-mono font-bold text-slate-900 dark:text-slate-100">
                                            {{ number_format($req->total_days, 1) }}
                                        </td>
                                        <td class="py-3 px-4 max-w-xs truncate theme-muted" title="{{ $req->reason }}">
                                            {{ $req->reason }}
                                        </td>
                                        <td class="py-3 px-4 text-right space-x-1.5 whitespace-nowrap">
                                            <button type="button" @click="openApproveModal({{ $req->id }}, '{{ $req->request_code }}')"
                                                    class="bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-2.5 py-1.5 rounded text-xs transition-colors cursor-pointer">
                                                ✓ Approve
                                            </button>
                                            <button type="button" @click="openRejectModal({{ $req->id }}, '{{ $req->request_code }}')"
                                                    class="bg-rose-600 hover:bg-rose-700 text-white font-semibold px-2.5 py-1.5 rounded text-xs transition-colors cursor-pointer">
                                                ✗ Reject
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="py-8 text-center theme-muted text-xs">
                                            <div class="text-2xl mb-1">🎉</div>
                                            All leave applications have been reviewed. No pending requests.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif

        {{-- TAB 2: My Time-Off Applications --}}
        <div x-show="activeTab === 'my_leaves'" class="space-y-4">
            <div class="theme-card rounded-2xl border shadow-sm overflow-hidden">
                <div class="p-4 border-b border-inherit flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">My Leave Applications &amp; History</h2>
                        <p class="text-xs theme-muted">Track status of submitted leave requests and supervisor remarks.</p>
                    </div>
                    <button type="button" onclick="document.getElementById('modal-apply-leave').classList.remove('hidden')"
                            class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:underline cursor-pointer">
                        + New Application
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-inherit text-left text-xs">
                        <thead>
                            <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                                <th class="py-3 px-4">Request Code</th>
                                <th class="py-3 px-4">Leave Policy</th>
                                <th class="py-3 px-4">Date Range</th>
                                <th class="py-3 px-4 text-center">Days</th>
                                <th class="py-3 px-4">Status</th>
                                <th class="py-3 px-4">Reason</th>
                                <th class="py-3 px-4">Manager Remarks</th>
                                <th class="py-3 px-4 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-inherit">
                            @forelse($myRequests as $req)
                                <tr class="hover:bg-slate-500/5 dark:hover:bg-white/5 transition-colors">
                                    <td class="py-3 px-4 font-mono font-bold text-indigo-600 dark:text-indigo-400">
                                        {{ $req->request_code }}
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[11px] font-semibold border"
                                              style="background-color: {{ $req->leaveType->color }}15; color: {{ $req->leaveType->color }}; border-color: {{ $req->leaveType->color }}40;">
                                            <span class="w-1.5 h-1.5 rounded-full" style="background-color: {{ $req->leaveType->color }}"></span>
                                            {{ $req->leaveType->name }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 font-mono text-slate-800 dark:text-slate-200">
                                        {{ $req->start_date->format('d-M-Y') }} <span class="theme-muted">to</span> {{ $req->end_date->format('d-M-Y') }}
                                    </td>
                                    <td class="py-3 px-4 text-center font-mono font-bold text-slate-900 dark:text-slate-100">
                                        {{ number_format($req->total_days, 1) }}
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase border {{ $req->statusBadgeClass() }}">
                                            {{ $req->status }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 max-w-xs truncate theme-muted" title="{{ $req->reason }}">
                                        {{ $req->reason }}
                                    </td>
                                    <td class="py-3 px-4 theme-muted text-[11px]">
                                        {{ $req->manager_notes ?? '—' }}
                                    </td>
                                    <td class="py-3 px-4 text-right">
                                        @if($req->status === 'pending')
                                            <form method="POST" action="{{ route('hrms.leaves.cancel', $req->id) }}" class="inline">
                                                @csrf
                                                <button type="submit" onclick="return confirm('Cancel this leave request?')"
                                                        class="text-[11px] text-rose-600 hover:text-rose-700 font-semibold cursor-pointer">
                                                    Cancel
                                                </button>
                                            </form>
                                        @else
                                            <span class="theme-muted text-[10px] font-mono">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="py-6 text-center theme-muted text-xs">
                                        You have not submitted any leave applications yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- TAB 3: Company Leave Register (Managers) --}}
        @if($isManager)
            <div x-show="activeTab === 'all_leaves'" class="space-y-4">
                {{-- Filter bar --}}
                <div class="theme-card p-4 rounded-xl border shadow-2xs">
                    <form method="GET" action="{{ route('hrms.leaves.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                        <div>
                            <label class="block text-[11px] font-semibold uppercase tracking-wider theme-muted mb-1">Search Employee</label>
                            <input type="text" name="search" value="{{ request('search') }}"
                                   placeholder="Name, code..."
                                   class="theme-input w-full text-xs rounded-lg px-3 py-2 border">
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold uppercase tracking-wider theme-muted mb-1">Status</label>
                            <select name="status" class="theme-input w-full text-xs rounded-lg px-3 py-2 border">
                                <option value="">All Statuses</option>
                                <option value="pending" @selected(request('status') === 'pending')>Pending</option>
                                <option value="approved" @selected(request('status') === 'approved')>Approved</option>
                                <option value="rejected" @selected(request('status') === 'rejected')>Rejected</option>
                                <option value="cancelled" @selected(request('status') === 'cancelled')>Cancelled</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold uppercase tracking-wider theme-muted mb-1">Policy Type</label>
                            <select name="leave_type_id" class="theme-input w-full text-xs rounded-lg px-3 py-2 border">
                                <option value="">All Policies</option>
                                @foreach($leaveTypes as $lt)
                                    <option value="{{ $lt->id }}" @selected(request('leave_type_id') == $lt->id)>{{ $lt->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="flex items-center gap-2">
                            <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-4 py-2 rounded-lg text-xs transition-colors cursor-pointer w-full">
                                Filter Register
                            </button>
                            <a href="{{ route('hrms.leaves.index') }}" class="theme-card border px-3 py-2 rounded-lg text-xs font-semibold theme-muted hover:text-slate-900 transition-colors">
                                Reset
                            </a>
                        </div>
                    </form>
                </div>

                {{-- All requests table --}}
                <div class="theme-card rounded-2xl border shadow-sm overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-inherit text-left text-xs">
                            <thead>
                                <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                                    <th class="py-3 px-4">Request Code</th>
                                    <th class="py-3 px-4">Employee</th>
                                    <th class="py-3 px-4">Policy</th>
                                    <th class="py-3 px-4">Dates</th>
                                    <th class="py-3 px-4 text-center">Days</th>
                                    <th class="py-3 px-4">Status</th>
                                    <th class="py-3 px-4">Reviewed By</th>
                                    <th class="py-3 px-4">Remarks</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-inherit">
                                @forelse($allRequests as $req)
                                    <tr class="hover:bg-slate-500/5 dark:hover:bg-white/5 transition-colors">
                                        <td class="py-3 px-4 font-mono font-bold text-indigo-600 dark:text-indigo-400">
                                            {{ $req->request_code }}
                                        </td>
                                        <td class="py-3 px-4">
                                            <div class="font-semibold text-slate-900 dark:text-slate-100">
                                                {{ $req->employee->full_name }}
                                            </div>
                                            <div class="text-[10px] theme-muted font-mono">
                                                {{ $req->employee->employee_code }} • {{ $req->employee->department->name ?? 'Dept' }}
                                            </div>
                                        </td>
                                        <td class="py-3 px-4">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-semibold border"
                                                  style="background-color: {{ $req->leaveType->color }}15; color: {{ $req->leaveType->color }}; border-color: {{ $req->leaveType->color }}40;">
                                                {{ $req->leaveType->code }} - {{ $req->leaveType->name }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 font-mono text-slate-800 dark:text-slate-200">
                                            {{ $req->start_date->format('d-M-Y') }} to {{ $req->end_date->format('d-M-Y') }}
                                        </td>
                                        <td class="py-3 px-4 text-center font-mono font-bold">
                                            {{ number_format($req->total_days, 1) }}
                                        </td>
                                        <td class="py-3 px-4">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase border {{ $req->statusBadgeClass() }}">
                                                {{ $req->status }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 theme-muted text-[11px]">
                                            {{ $req->actionBy?->name ?? '—' }}
                                        </td>
                                        <td class="py-3 px-4 max-w-xs truncate theme-muted" title="{{ $req->manager_notes ?? $req->reason }}">
                                            {{ $req->manager_notes ?? $req->reason }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="py-6 text-center theme-muted text-xs">
                                            No leave records match the filter criteria.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($allRequests->hasPages())
                        <div class="p-3 border-t border-inherit">
                            {{ $allRequests->links() }}
                        </div>
                    @endif
                </div>
            </div>
        @endif

        {{-- Apply for Leave Modal --}}
        <div id="modal-apply-leave" class="hidden fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="theme-card w-full max-w-lg rounded-2xl border shadow-2xl p-6 relative">
                <div class="flex items-center justify-between pb-3 border-b border-inherit">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">Submit Time-Off Application</h3>
                        <p class="text-xs theme-muted">Select statutory leave policy, duration, and provide justification.</p>
                    </div>
                    <button type="button" onclick="document.getElementById('modal-apply-leave').classList.add('hidden')"
                            class="text-slate-400 hover:text-slate-600 text-lg font-bold cursor-pointer">
                        &times;
                    </button>
                </div>

                <form method="POST" action="{{ route('hrms.leaves.apply') }}" class="mt-4 space-y-4"
                      x-data="{
                          startDate: '{{ now()->toDateString() }}',
                          endDate: '{{ now()->toDateString() }}',
                          totalDays: 1.0,
                          calcDays() {
                              if (this.startDate && this.endDate) {
                                  const d1 = new Date(this.startDate);
                                  const d2 = new Date(this.endDate);
                                  const diffTime = d2.getTime() - d1.getTime();
                                  const days = Math.floor(diffTime / (1000 * 3600 * 24)) + 1;
                                  this.totalDays = days > 0 ? days : 1.0;
                              }
                          }
                      }">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Leave Policy / Type <span class="text-rose-500">*</span></label>
                        <select name="leave_type_id" required class="theme-input w-full text-xs rounded-lg px-3 py-2 border">
                            @foreach($leaveTypes as $lt)
                                @php
                                    $rem = $employee ? $employee->getLeaveBalance($lt->id) : $lt->annual_quota;
                                @endphp
                                <option value="{{ $lt->id }}">
                                    {{ $lt->name }} ({{ $lt->code }}) — {{ number_format($rem, 1) }} days remaining
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Start Date <span class="text-rose-500">*</span></label>
                            <input type="date" name="start_date" x-model="startDate" @change="calcDays()" required
                                   class="theme-input w-full text-xs rounded-lg px-3 py-2 border font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">End Date <span class="text-rose-500">*</span></label>
                            <input type="date" name="end_date" x-model="endDate" @change="calcDays()" required
                                   class="theme-input w-full text-xs rounded-lg px-3 py-2 border font-mono">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Total Days Requested</label>
                        <input type="number" name="total_days" x-model="totalDays" step="0.5" min="0.5" required
                               class="theme-input w-full text-xs rounded-lg px-3 py-2 border font-mono font-bold">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Reason / Justification <span class="text-rose-500">*</span></label>
                        <textarea name="reason" rows="3" required placeholder="Specify reason for time-off, handover arrangements..."
                                  class="theme-input w-full text-xs rounded-lg px-3 py-2 border"></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-inherit">
                        <button type="button" onclick="document.getElementById('modal-apply-leave').classList.add('hidden')"
                                class="theme-card border px-4 py-2 rounded-lg text-xs font-semibold hover:bg-black/5 dark:hover:bg-white/5 transition-colors cursor-pointer">
                            Cancel
                        </button>
                        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-4 py-2 rounded-lg text-xs transition-colors cursor-pointer">
                            Submit Application
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Approve Leave Modal --}}
        <div id="modal-approve-leave" class="hidden fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="theme-card w-full max-w-md rounded-2xl border shadow-2xl p-6 relative">
                <div class="flex items-center justify-between pb-3 border-b border-inherit">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">Authorize Leave Application</h3>
                        <p class="text-xs theme-muted" x-text="'Grant supervisory sign-off for request ' + approveLeaveCode"></p>
                    </div>
                    <button type="button" onclick="document.getElementById('modal-approve-leave').classList.add('hidden')"
                            class="text-slate-400 hover:text-slate-600 text-lg font-bold cursor-pointer">
                        &times;
                    </button>
                </div>

                <form :action="'{{ url('/hrms/leaves') }}/' + approveLeaveId + '/approve'" method="POST" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Authorization / Review Notes</label>
                        <textarea name="manager_notes" rows="3" placeholder="Leave authorized. Coverage arranged / handover confirmed..."
                                  class="theme-input w-full text-xs rounded-lg px-3 py-2 border"></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-inherit">
                        <button type="button" onclick="document.getElementById('modal-approve-leave').classList.add('hidden')"
                                class="theme-card border px-4 py-2 rounded-lg text-xs font-semibold hover:bg-black/5 dark:hover:bg-white/5 transition-colors cursor-pointer">
                            Cancel
                        </button>
                        <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-4 py-2 rounded-lg text-xs transition-colors cursor-pointer">
                            Confirm Approval
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Reject Leave Modal --}}
        <div id="modal-reject-leave" class="hidden fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="theme-card w-full max-w-md rounded-2xl border shadow-2xl p-6 relative">
                <div class="flex items-center justify-between pb-3 border-b border-inherit">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">Reject Leave Application</h3>
                        <p class="text-xs theme-muted" x-text="'Provide reason for declining request ' + rejectLeaveCode"></p>
                    </div>
                    <button type="button" onclick="document.getElementById('modal-reject-leave').classList.add('hidden')"
                            class="text-slate-400 hover:text-slate-600 text-lg font-bold cursor-pointer">
                        &times;
                    </button>
                </div>

                <form :action="'{{ url('/hrms/leaves') }}/' + rejectLeaveId + '/reject'" method="POST" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Rejection Remarks <span class="text-rose-500">*</span></label>
                        <textarea name="manager_notes" rows="3" required placeholder="Project deliverables clash, team coverage limitation, or documentation needed..."
                                  class="theme-input w-full text-xs rounded-lg px-3 py-2 border"></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-inherit">
                        <button type="button" onclick="document.getElementById('modal-reject-leave').classList.add('hidden')"
                                class="theme-card border px-4 py-2 rounded-lg text-xs font-semibold hover:bg-black/5 dark:hover:bg-white/5 transition-colors cursor-pointer">
                            Cancel
                        </button>
                        <button type="submit" class="bg-rose-600 hover:bg-rose-700 text-white font-semibold px-4 py-2 rounded-lg text-xs transition-colors cursor-pointer">
                            Confirm Rejection
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
