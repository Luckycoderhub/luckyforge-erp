<x-layouts.app title="Create Project" :breadcrumbs="['Projects' => route('projects.index'), 'New Project' => '']">
    <form method="POST" action="{{ route('projects.store') }}" class="space-y-4 max-w-3xl mx-auto">
        @csrf

        <x-card title="Project Charter & Metadata" subtitle="Define scope, ownership, budget thresholds, and delivery milestones">
            <div class="space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Project Code / Number *</label>
                        <input type="text" name="project_number" value="{{ old('project_number', 'PRJ-' . date('Y') . '-' . rand(100, 999)) }}" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Project Priority *</label>
                        <select name="priority" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                            <option value="low" {{ old('priority') === 'low' ? 'selected' : '' }}>Low</option>
                            <option value="medium" {{ old('priority', 'medium') === 'medium' ? 'selected' : '' }}>Medium</option>
                            <option value="high" {{ old('priority') === 'high' ? 'selected' : '' }}>High</option>
                            <option value="urgent" {{ old('priority') === 'urgent' ? 'selected' : '' }}>Urgent</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Project Title / Deliverable *</label>
                    <input type="text" name="name" value="{{ old('name') }}" placeholder="e.g. Warehouse Automation Enclosures Fabrication" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-medium">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Client / Partner (Optional)</label>
                        <select name="customer_id" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                            <option value="">Internal / No Client</option>
                            @foreach ($clients as $client)
                                <option value="{{ $client->id }}" {{ old('customer_id') == $client->id ? 'selected' : '' }}>
                                    {{ $client->name }} ({{ $client->partner_number }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Project Manager</label>
                        <select name="manager_id" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                            <option value="">Select Manager...</option>
                            @foreach ($managers as $manager)
                                <option value="{{ $manager->id }}" {{ old('manager_id') == $manager->id ? 'selected' : '' }}>
                                    {{ $manager->name }} ({{ $manager->email }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Budget Allocation ({{ $currencySymbol }}) *</label>
                        <input type="number" step="0.0001" name="budget" value="{{ old('budget', '50000.0000') }}" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono font-bold text-slate-900 dark:text-slate-100">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Planned Start Date</label>
                        <input type="date" name="start_date" value="{{ old('start_date', date('Y-m-d')) }}" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Target Due Date</label>
                        <input type="date" name="due_date" value="{{ old('due_date', date('Y-m-d', strtotime('+30 days'))) }}" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Charter Description / Scope</label>
                    <textarea name="description" rows="3" placeholder="Outline deliverables, scope constraints, and engineering expectations..." class="theme-input rounded px-2.5 py-1.5 text-xs w-full">{{ old('description') }}</textarea>
                </div>
            </div>

            <div class="mt-4 flex justify-end gap-2 border-t border-inherit pt-3">
                <a href="{{ route('projects.index') }}" class="theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 font-medium">Cancel</a>
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-4 py-1.5 rounded text-xs shadow-xs">Initialize Project</button>
            </div>
        </x-card>
    </form>
</x-layouts.app>