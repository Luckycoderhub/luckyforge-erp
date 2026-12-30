<x-layouts.app title="User Profile & Security" :breadcrumbs="['Profile' => '']">
    <div class="space-y-6 max-w-4xl">
        {{-- Profile Header Card --}}
        <div class="theme-card border rounded-xl p-5 shadow-xs">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    @if ($user->avatar_url)
                        <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="w-14 h-14 rounded-xl object-cover shadow-md border border-slate-200 dark:border-slate-700">
                    @else
                        <div class="w-14 h-14 rounded-xl bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center text-white text-xl font-bold shadow-md">
                            {{ strtoupper(substr($user->name, 0, 1)) }}
                        </div>
                    @endif
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="text-base font-semibold text-slate-900 dark:text-slate-100">{{ $user->name }}</h2>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-500/10 text-emerald-500 border border-emerald-500/20">
                                Active Account
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ $user->email }}</p>
                        <div class="flex flex-wrap items-center gap-1.5 mt-2">
                            @forelse ($user->roles as $role)
                                <span class="px-2 py-0.5 text-[10.5px] rounded-md font-medium border {{ $role->badgeClasses() }}">
                                    {{ $role->name }}
                                </span>
                            @empty
                                <span class="text-[11px] text-slate-400 italic">Standard Staff Access</span>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="text-xs text-slate-500 dark:text-slate-400 sm:text-right border-t sm:border-t-0 pt-3 sm:pt-0">
                    <div>Member since: <strong class="text-slate-700 dark:text-slate-300">{{ $user->created_at->format('M d, Y') }}</strong></div>
                    <div class="mt-0.5">Account ID: <code class="font-mono text-indigo-500 font-semibold">#{{ str_pad($user->id, 5, '0', STR_PAD_LEFT) }}</code></div>
                </div>
            </div>
        </div>

        {{-- Profile Details & Password Form --}}
        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                {{-- Personal Information Card --}}
                <div class="theme-card border rounded-xl p-5 shadow-xs flex flex-col justify-between">
                    <div>
                        <div class="flex items-center gap-2.5 mb-4 pb-3 border-b border-inherit">
                            <div class="w-8 h-8 rounded-lg bg-indigo-500/10 text-indigo-500 flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-xs font-semibold text-slate-900 dark:text-slate-100">Personal Details</h3>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">Update your account name, registered work email, and photo</p>
                            </div>
                        </div>

                        <div class="space-y-4">
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">
                                    Profile Photo
                                </label>
                                <div class="flex items-center gap-3">
                                    @if ($user->avatar_url)
                                        <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="w-10 h-10 rounded-lg object-cover border border-slate-200 dark:border-slate-700 shrink-0">
                                    @else
                                        <div class="w-10 h-10 rounded-lg bg-indigo-500/10 text-indigo-500 flex items-center justify-center font-bold text-sm shrink-0 border border-indigo-500/20">
                                            {{ strtoupper(substr($user->name, 0, 1)) }}
                                        </div>
                                    @endif
                                    <div class="flex-1 min-w-0">
                                        <input type="file"
                                               id="photo"
                                               name="photo"
                                               accept="image/png,image/jpeg,image/jpg,image/webp"
                                               class="theme-input w-full px-2.5 py-1.5 rounded-lg text-xs border file:mr-2 file:py-1 file:px-2.5 file:rounded file:border-0 file:text-[11px] file:font-semibold file:bg-indigo-600 file:text-white hover:file:bg-indigo-700 cursor-pointer">
                                        <p class="text-[10.5px] text-slate-500 dark:text-slate-400 mt-1">PNG, JPG, or WEBP up to 2MB</p>
                                    </div>
                                </div>
                                @if ($user->avatar)
                                    <div class="mt-2 flex items-center gap-2">
                                        <label class="inline-flex items-center gap-1.5 text-[11px] text-slate-600 dark:text-slate-400 cursor-pointer">
                                            <input type="checkbox" name="remove_photo" value="1" class="rounded text-rose-600 focus:ring-0">
                                            <span>Remove current photo</span>
                                        </label>
                                    </div>
                                @endif
                                @error('photo')
                                    <p class="mt-1 text-[11px] text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="name" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">
                                    Full Name <span class="text-rose-500">*</span>
                                </label>
                                <input type="text"
                                       id="name"
                                       name="name"
                                       value="{{ old('name', $user->name) }}"
                                       required
                                       class="theme-input w-full px-3 py-2 rounded-lg text-xs border focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 @error('name') border-rose-500 @enderror">
                                @error('name')
                                    <p class="mt-1 text-[11px] text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="email" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">
                                    Work Email Address <span class="text-rose-500">*</span>
                                </label>
                                <input type="email"
                                       id="email"
                                       name="email"
                                       value="{{ old('email', $user->email) }}"
                                       required
                                       class="theme-input w-full px-3 py-2 rounded-lg text-xs border focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 @error('email') border-rose-500 @enderror">
                                @error('email')
                                    <p class="mt-1 text-[11px] text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="rounded-lg bg-slate-500/5 p-3 text-[11px] text-slate-500 dark:text-slate-400">
                                <span class="font-semibold text-slate-700 dark:text-slate-300">Note:</span> Changing your email address will update your login username for future sessions.
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Security & Password Card --}}
                <div class="theme-card border rounded-xl p-5 shadow-xs flex flex-col justify-between">
                    <div>
                        <div class="flex items-center gap-2.5 mb-4 pb-3 border-b border-inherit">
                            <div class="w-8 h-8 rounded-lg bg-purple-500/10 text-purple-500 flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-xs font-semibold text-slate-900 dark:text-slate-100">Security Credentials</h3>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">Leave blank if you do not want to change your password</p>
                            </div>
                        </div>

                        <div class="space-y-4">
                            <div>
                                <label for="current_password" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">
                                    Current Password
                                </label>
                                <input type="password"
                                       id="current_password"
                                       name="current_password"
                                       autocomplete="current-password"
                                       placeholder="Enter current password to verify"
                                       class="theme-input w-full px-3 py-2 rounded-lg text-xs border focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 @error('current_password') border-rose-500 @enderror">
                                @error('current_password')
                                    <p class="mt-1 text-[11px] text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="password" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">
                                    New Password
                                </label>
                                <input type="password"
                                       id="password"
                                       name="password"
                                       autocomplete="new-password"
                                       placeholder="Minimum 8 characters"
                                       class="theme-input w-full px-3 py-2 rounded-lg text-xs border focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 @error('password') border-rose-500 @enderror">
                                @error('password')
                                    <p class="mt-1 text-[11px] text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="password_confirmation" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">
                                    Confirm New Password
                                </label>
                                <input type="password"
                                       id="password_confirmation"
                                       name="password_confirmation"
                                       autocomplete="new-password"
                                       placeholder="Repeat new password"
                                       class="theme-input w-full px-3 py-2 rounded-lg text-xs border focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('dashboard') }}" class="px-4 py-2 rounded-lg border theme-card text-xs font-medium hover:bg-slate-500/10 transition-colors">
                    Cancel
                </a>
                <button type="submit" class="px-5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs flex items-center gap-1.5 transition-colors cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>Save Changes</span>
                </button>
            </div>
        </form>
    </div>
</x-layouts.app>
