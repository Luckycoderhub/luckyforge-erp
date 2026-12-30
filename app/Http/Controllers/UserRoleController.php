<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserRoleController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->input('search');
        $roleFilter = $request->input('role');

        $usersQuery = User::with('roles')
            ->orderBy('name');

        if (!empty($search)) {
            $usersQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if (!empty($roleFilter)) {
            $usersQuery->whereHas('roles', function ($q) use ($roleFilter) {
                $q->where('slug', $roleFilter);
            });
        }

        $users = $usersQuery->paginate(20)->withQueryString();
        $roles = Role::orderBy('name')->get();

        return view('admin.users.index', compact('users', 'roles', 'search', 'roleFilter'));
    }

    public function create(): View
    {
        abort_unless(auth()->user()->can('admin.users.manage') || auth()->user()->isAdmin(), 403, 'Unauthorized to create staff users.');

        $roles = Role::orderBy('name')->get();

        return view('admin.users.create', compact('roles'));
    }

    public function edit(User $user): View
    {
        abort_unless(auth()->user()->can('admin.users.manage') || auth()->user()->isAdmin(), 403, 'Unauthorized to edit staff users.');

        $roles = Role::orderBy('name')->get();
        $userRoleIds = $user->roles->pluck('id')->all();

        return view('admin.users.edit', compact('user', 'roles', 'userRoleIds'));
    }

    public function editGeneral(Request $request): View|RedirectResponse
    {
        $targetUser = $request->has('id') ? User::find($request->id) : auth()->user();
        if ($targetUser) {
            return $this->edit($targetUser);
        }

        return redirect()->route('admin.users.index');
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->can('admin.users.manage') || auth()->user()->isAdmin(), 403, 'Unauthorized to manage staff users.');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['nullable', 'string'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['exists:roles,id'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => \Illuminate\Support\Facades\Hash::make($validated['password']),
            'is_active' => $request->boolean('is_active', true),
        ]);

        $roleIds = $validated['roles'] ?? [];

        // Support dropdown assignment (role slug or id)
        if ($request->filled('role')) {
            $roleVal = $request->input('role');
            $roleModel = is_numeric($roleVal) ? Role::find($roleVal) : Role::where('slug', $roleVal)->first();
            if ($roleModel && !in_array($roleModel->id, $roleIds)) {
                $roleIds[] = $roleModel->id;
            }
        }

        if (!empty($roleIds)) {
            $user->roles()->sync($roleIds);
            $firstRole = Role::find($roleIds[0]);
            if ($firstRole && \App\Enums\Role::tryFrom($firstRole->slug)) {
                $user->update(['role' => \App\Enums\Role::from($firstRole->slug)]);
            }
        }

        $user->clearPermissionCache();

        return redirect()->route('admin.users.index')
            ->with('success', "New staff user [{$user->name}] has been created successfully.");
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        abort_unless(auth()->user()->can('admin.users.manage') || auth()->user()->isAdmin(), 403, 'Unauthorized to manage staff users.');

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user->update([
            'password' => \Illuminate\Support\Facades\Hash::make($validated['password']),
        ]);

        return redirect()->route('admin.users.index')
            ->with('success', "Credentials for user [{$user->name}] have been successfully updated.");
    }

    public function destroy(User $user): RedirectResponse
    {
        abort_unless(auth()->user()->can('admin.users.manage') || auth()->user()->isAdmin(), 403, 'Unauthorized to manage staff users.');

        if ($user->id === auth()->id()) {
            return redirect()->route('admin.users.index')
                ->with('error', 'You cannot delete your own active administrator account.');
        }

        $userName = $user->name;
        $user->roles()->detach();
        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('success', "Staff user [{$userName}] has been permanently removed.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless(auth()->user()->can('admin.users.manage') || auth()->user()->isAdmin(), 403, 'Unauthorized to manage staff users.');

        if ($request->hasAny(['name', 'email', 'is_active'])) {
            $userAttrs = $request->validate([
                'name' => ['sometimes', 'required', 'string', 'max:255'],
                'email' => ['sometimes', 'required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
            ]);
            if ($request->has('is_active')) {
                $userAttrs['is_active'] = $request->boolean('is_active');
            }
            $user->update($userAttrs);
        }

        $validated = $request->validate([
            'role' => ['nullable', 'string'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['exists:roles,id'],
        ]);

        $roleIds = $validated['roles'] ?? [];

        // Support dropdown assignment (role slug or id)
        if ($request->filled('role')) {
            $roleVal = $request->input('role');
            $roleModel = is_numeric($roleVal) ? Role::find($roleVal) : Role::where('slug', $roleVal)->first();
            if ($roleModel && !in_array($roleModel->id, $roleIds)) {
                $roleIds[] = $roleModel->id;
            }
        }

        if ($request->has('roles') || $request->filled('role')) {
            $user->roles()->sync($roleIds);
            $user->clearPermissionCache();

            // If the user has assigned roles and current enum role is outdated or empty, sync primary role
            if (!empty($roleIds)) {
                $firstRole = Role::find($roleIds[0]);
                if ($firstRole && \App\Enums\Role::tryFrom($firstRole->slug)) {
                    $user->update(['role' => \App\Enums\Role::from($firstRole->slug)]);
                }
            } else {
                $user->update(['role' => null]);
            }
        }

        return redirect()->route('admin.users.index')
            ->with('success', "Security roles and details for user [{$user->name}] successfully updated.");
    }

    /**
     * Super Admin user impersonation: sign into another staff user's profile.
     */
    public function impersonate(Request $request, User $user): RedirectResponse
    {
        $currentAuth = auth()->user();

        // Security gate: only super admin can impersonate
        if (!$currentAuth || (!$currentAuth->isAdmin() && !$currentAuth->hasRole('admin'))) {
            abort(403, 'Unauthorized. Super Administrator security clearance required.');
        }

        // Disallow impersonating self
        if ($user->id === $currentAuth->id) {
            return redirect()->back()->with('error', 'You are already signed into your active session.');
        }

        // Save original admin user ID in session
        if (!session()->has('impersonator_id')) {
            session()->put('impersonator_id', $currentAuth->id);
            session()->put('impersonator_name', $currentAuth->name);
        }

        \Illuminate\Support\Facades\Auth::login($user);
        $user->clearPermissionCache();

        return redirect()->route('dashboard')
            ->with('success', "Impersonation active: You are now viewing the ERP as [{$user->name}]. All screen views and authorization gates reflect their role.");
    }

    /**
     * Restore original Super Admin session.
     */
    public function leaveImpersonation(Request $request): RedirectResponse
    {
        if (!session()->has('impersonator_id')) {
            return redirect()->route('dashboard');
        }

        $adminId = session()->pull('impersonator_id');
        session()->forget('impersonator_name');

        $admin = User::findOrFail($adminId);
        \Illuminate\Support\Facades\Auth::login($admin);
        $admin->clearPermissionCache();

        return redirect()->route('admin.users.index')
            ->with('success', "Session restored: Returned to Super Administrator account [{$admin->name}].");
    }
}
