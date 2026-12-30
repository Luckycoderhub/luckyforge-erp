<x-layouts.app title="Edit Employee: {{ $employee->full_name }}" :breadcrumbs="['HRMS' => route('hrms.dashboard'), 'Employees' => route('hrms.employees.index'), $employee->employee_code => route('hrms.employees.show', $employee->id), 'Edit' => '']">
    <div class="max-w-5xl mx-auto space-y-4">
        {{-- Header Bar --}}
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-base font-bold tracking-tight text-slate-900 dark:text-slate-100">Edit Employee Profile [{{ $employee->employee_code }}]</h2>
                <p class="text-xs theme-muted">Update contact details, job parameters, dual-bound system user, and statutory records</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('hrms.employees.show', $employee->id) }}" class="theme-card px-3 py-1.5 rounded text-xs border theme-muted hover:text-slate-200">
                    &larr; View 360° Profile
                </a>
            </div>
        </div>

        <form method="POST" action="{{ route('hrms.employees.update', $employee->id) }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @method('PUT')

            {{-- Card 1: Personal & Identification --}}
            <x-card title="Personal Identity & Contact" subtitle="Primary legal employee information and contact channels">
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3.5 text-xs">
                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">First Name *</label>
                        <input type="text" name="first_name" value="{{ old('first_name', $employee->first_name) }}" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                        @error('first_name') <span class="text-rose-500 text-[10.5px]">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Last Name *</label>
                        <input type="text" name="last_name" value="{{ old('last_name', $employee->last_name) }}" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                        @error('last_name') <span class="text-rose-500 text-[10.5px]">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Corporate Email Address *</label>
                        <input type="email" name="email" value="{{ old('email', $employee->email) }}" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                        @error('email') <span class="text-rose-500 text-[10.5px]">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Contact Phone / Mobile</label>
                        <input type="text" name="phone" value="{{ old('phone', $employee->phone) }}" class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                        @error('phone') <span class="text-rose-500 text-[10.5px]">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Gender</label>
                        <select name="gender" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                            <option value="">Select Gender</option>
                            <option value="male" {{ old('gender', $employee->gender) === 'male' ? 'selected' : '' }}>Male</option>
                            <option value="female" {{ old('gender', $employee->gender) === 'female' ? 'selected' : '' }}>Female</option>
                            <option value="other" {{ old('gender', $employee->gender) === 'other' ? 'selected' : '' }}>Other</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Date of Birth</label>
                        <input type="date" name="date_of_birth" value="{{ old('date_of_birth', $employee->date_of_birth?->toDateString()) }}" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                    </div>

                    <div class="sm:col-span-3">
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Update Avatar Photo</label>
                        <input type="file" name="avatar" accept="image/*" class="theme-input rounded px-2.5 py-1 text-xs w-full">
                        @error('avatar') <span class="text-rose-500 text-[10.5px]">{{ $message }}</span> @enderror
                    </div>
                </div>
            </x-card>

            {{-- Card 2: Employment Parameters & Dual-Binding --}}
            <x-card title="Organizational Position & System User Dual-Binding" subtitle="Department allocation, job designation, reporting hierarchy, and ERP login binding">
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3.5 text-xs">
                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Department *</label>
                        <select name="department_id" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                            @foreach ($departments as $dept)
                                <option value="{{ $dept->id }}" {{ old('department_id', $employee->department_id) == $dept->id ? 'selected' : '' }}>
                                    {{ $dept->name }} ({{ $dept->code }})
                                </option>
                            @endforeach
                        </select>
                        @error('department_id') <span class="text-rose-500 text-[10.5px]">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Designation / Role *</label>
                        <select name="designation_id" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                            @foreach ($designations as $desig)
                                <option value="{{ $desig->id }}" {{ old('designation_id', $employee->designation_id) == $desig->id ? 'selected' : '' }}>
                                    {{ $desig->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('designation_id') <span class="text-rose-500 text-[10.5px]">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Date of Joining *</label>
                        <input type="date" name="date_of_joining" value="{{ old('date_of_joining', $employee->date_of_joining->toDateString()) }}" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                        @error('date_of_joining') <span class="text-rose-500 text-[10.5px]">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Employment Type *</label>
                        <select name="employment_type" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                            @foreach ($employmentTypes as $et)
                                <option value="{{ $et->value }}" {{ old('employment_type', $employee->employment_type->value ?? $employee->employment_type) === $et->value ? 'selected' : '' }}>
                                    {{ $et->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Employment Status *</label>
                        <select name="status" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                            @foreach ($statuses as $st)
                                <option value="{{ $st->value }}" {{ old('status', $employee->status->value ?? $employee->status) === $st->value ? 'selected' : '' }}>
                                    {{ $st->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Reporting Manager</label>
                        <select name="reporting_manager_id" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                            <option value="">No Direct Manager (Executive)</option>
                            @foreach ($managers as $mgr)
                                <option value="{{ $mgr->id }}" {{ old('reporting_manager_id', $employee->reporting_manager_id) == $mgr->id ? 'selected' : '' }}>
                                    {{ $mgr->full_name }} ({{ $mgr->designation->name ?? $mgr->employee_code }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Assigned Shift Schedule</label>
                        <select name="shift_id" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                            <option value="">Default Company Shift</option>
                            @foreach ($shifts as $shift)
                                <option value="{{ $shift->id }}" {{ old('shift_id', $employee->shift_id) == $shift->id ? 'selected' : '' }}>
                                    {{ $shift->name }} ({{ \Carbon\Carbon::parse($shift->start_time)->format('h:i A') }} - {{ \Carbon\Carbon::parse($shift->end_time)->format('h:i A') }})
                                </option>
                            @endforeach
                        </select>
                        @error('shift_id') <span class="text-rose-500 text-[10.5px]">{{ $message }}</span> @enderror
                    </div>

                    {{-- System User Dual Binding Selector --}}
                    <div class="sm:col-span-3 p-3 rounded-xl bg-indigo-50/60 dark:bg-indigo-950/20 border border-indigo-200 dark:border-indigo-800/60">
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-[11px] font-bold text-indigo-900 dark:text-indigo-300 uppercase tracking-wide">
                                🔗 System User Dual-Binding (Optional)
                            </label>
                            <span class="text-[10.5px] text-indigo-700 dark:text-indigo-400">Controls login account connection and self-service capabilities</span>
                        </div>
                        <select name="user_id" class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-medium">
                            <option value="">-- No User Account Bound (Profile Only) --</option>
                            @foreach ($users as $u)
                                <option value="{{ $u->id }}" {{ old('user_id', $employee->user_id) == $u->id ? 'selected' : '' }}>
                                    {{ $u->name }} ({{ $u->email }}) — Role: {{ $u->role->label() ?? 'Staff' }}
                                </option>
                            @endforeach
                        </select>
                        @error('user_id') <span class="text-rose-500 text-[10.5px]">{{ $message }}</span> @enderror
                    </div>
                </div>
            </x-card>

            {{-- Card 3: Statutory & Banking Details --}}
            <x-card title="Statutory Identity & Banking Compliance" subtitle="PAN, Aadhaar, payroll bank account, and emergency contact details">
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3.5 text-xs">
                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">PAN Card Number</label>
                        <input type="text" name="pan_number" value="{{ old('pan_number', $employee->pan_number) }}" maxlength="10" class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono uppercase">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Aadhaar National ID (12 Digits)</label>
                        <input type="text" name="aadhaar_number" value="{{ old('aadhaar_number', $employee->aadhaar_number) }}" maxlength="12" class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Bank Name</label>
                        <input type="text" name="bank_name" value="{{ old('bank_name', $employee->bank_name) }}" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Bank Account Number</label>
                        <input type="text" name="bank_account_number" value="{{ old('bank_account_number', $employee->bank_account_number) }}" class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Bank IFSC Code</label>
                        <input type="text" name="bank_ifsc_code" value="{{ old('bank_ifsc_code', $employee->bank_ifsc_code) }}" maxlength="16" class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono uppercase">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Emergency Contact Name</label>
                        <input type="text" name="emergency_contact_name" value="{{ old('emergency_contact_name', $employee->emergency_contact_name) }}" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                    </div>

                    <div class="sm:col-span-3">
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Emergency Contact Phone</label>
                        <input type="text" name="emergency_contact_phone" value="{{ old('emergency_contact_phone', $employee->emergency_contact_phone) }}" class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                    </div>
                </div>
            </x-card>

            {{-- Submit Actions --}}
            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('hrms.employees.show', $employee->id) }}" class="theme-card px-4 py-2 rounded-lg text-xs font-semibold border hover:bg-black/5 dark:hover:bg-white/5">
                    Cancel
                </a>
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold px-6 py-2 rounded-lg text-xs shadow-sm transition-colors cursor-pointer">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</x-layouts.app>
