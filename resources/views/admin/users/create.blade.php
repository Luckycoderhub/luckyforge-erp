<x-layouts.app title="Create New Staff User" :breadcrumbs="['Administration' => route('admin.settings.edit'), 'User Directory' => route('admin.users.index'), 'Create User' => '']">
    <div class="max-w-3xl mx-auto space-y-6">
        {{-- Header Card --}}
        <div class="theme-card p-5 rounded-2xl border shadow-sm flex items-center justify-between">
            <div class="flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-indigo-500/20 to-purple-500/20 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-bold text-lg border border-indigo-500/30 shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                    </svg>
                </div>
                <div>
                    <h1 class="text-lg font-bold tracking-tight text-slate-900 dark:text-slate-100">Add New Staff User</h1>
                    <p class="text-xs theme-muted mt-0.5">Provision enterprise login credentials and assign role permissions.</p>
                </div>
            </div>

            <a href="{{ route('admin.users.index') }}" class="theme-card border px-3 py-2 rounded-lg text-xs font-semibold hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                &larr; Back to Directory
            </a>
        </div>

        {{-- Create User Form --}}
        <div class="theme-card rounded-2xl border shadow-sm overflow-hidden p-6">
            <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-5">
                @csrf

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">
                            Full Name <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. Elena Rostova"
                               class="theme-input w-full text-xs rounded-lg px-3 py-2.5 border @error('name') border-rose-500 @enderror">
                        @error('name')
                            <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">
                            Work Email Address <span class="text-rose-500">*</span>
                        </label>
                        <input type="email" name="email" value="{{ old('email') }}" required placeholder="e.g. hr@enterprise.local"
                               class="theme-input w-full text-xs rounded-lg px-3 py-2.5 border @error('email') border-rose-500 @enderror">
                        @error('email')
                            <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">
                            Password <span class="text-rose-500">*</span>
                        </label>
                        <input type="password" name="password" required minlength="8" placeholder="Minimum 8 characters"
                               class="theme-input w-full text-xs rounded-lg px-3 py-2.5 border @error('password') border-rose-500 @enderror">
                        @error('password')
                            <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">
                            Confirm Password <span class="text-rose-500">*</span>
                        </label>
                        <input type="password" name="password_confirmation" required minlength="8" placeholder="Re-type password"
                               class="theme-input w-full text-xs rounded-lg px-3 py-2.5 border">
                    </div>
                </div>

                {{-- Primary Role Dropdown (Includes HR Manager) --}}
                <div class="p-4 rounded-xl border border-indigo-500/20 bg-indigo-500/5 space-y-2">
                    <label class="block text-xs font-bold text-slate-900 dark:text-slate-100 uppercase tracking-wider">
                        Primary Role Assignment <span class="text-rose-500">*</span>
                    </label>
                    <p class="text-[11px] theme-muted mb-2">Select the main role profile that defines sidebar modules and primary authorization clearances.</p>
                    
                    <select name="role" id="user-primary-role" required class="theme-input w-full text-xs rounded-lg px-3 py-2.5 border font-semibold">
                        <option value="">-- Choose Role (Includes HR Manager) --</option>
                        @foreach($roles as $r)
                            <option value="{{ $r->slug }}" {{ old('role') === $r->slug ? 'selected' : '' }}>
                                {{ $r->name }} ({{ $r->slug }}) {{ $r->is_system ? '— [System Core]' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Optional Additional Role Checkboxes --}}
                <div class="space-y-2">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Additional / Multiple Security Roles (Optional)
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-48 overflow-y-auto p-2 border rounded-xl bg-slate-500/5">
                        @foreach($roles as $r)
                            <label class="flex items-start gap-2.5 p-2 rounded-lg border hover:bg-black/5 dark:hover:bg-white/5 transition-colors cursor-pointer text-xs">
                                <input type="checkbox" name="roles[]" value="{{ $r->id }}"
                                       {{ in_array($r->id, old('roles', [])) ? 'checked' : '' }}
                                       class="rounded text-indigo-600 mt-0.5">
                                <div class="min-w-0">
                                    <div class="font-semibold text-slate-900 dark:text-slate-100">{{ $r->name }}</div>
                                    <div class="text-[10px] theme-muted truncate">{{ $r->description }}</div>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="flex items-center gap-2 pt-2">
                    <input type="checkbox" name="is_active" id="is_active_chk" value="1" checked class="rounded text-indigo-600">
                    <label for="is_active_chk" class="text-xs font-medium text-slate-800 dark:text-slate-200">
                        Account is Active and authorized to sign in immediately
                    </label>
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-inherit">
                    <a href="{{ route('admin.users.index') }}" class="theme-card border px-4 py-2 rounded-lg text-xs font-semibold hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                        Cancel
                    </a>
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-5 py-2 rounded-lg text-xs transition-colors cursor-pointer shadow-xs">
                        Create Staff Account
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-layouts.app>
