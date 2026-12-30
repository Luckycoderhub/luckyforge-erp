<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use App\Models\SidebarItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RolePermissionController extends Controller
{
    public function index(Request $request): View
    {
        $roles = Role::withCount('users')->with('permissions')->orderBy('id')->get();
        $permissionsByModule = Permission::all()->groupBy('module');

        // 2D lookup map: $matrix[role_id][permission_id] = true
        $matrix = [];
        foreach ($roles as $role) {
            $matrix[$role->id] = $role->permissions->pluck('id')->flip()->toArray();
        }

        return view('admin.roles.index', compact('roles', 'permissionsByModule', 'matrix'));
    }

    public function toggle(Request $request): JsonResponse
    {
        abort_unless(auth()->user()->can('admin.roles.manage') || auth()->user()->isAdmin(), 403, 'Unauthorized to configure security matrix.');

        $validated = $request->validate([
            'role_id' => ['required', 'exists:roles,id'],
            'permission_id' => ['required', 'exists:permissions,id'],
            'assigned' => ['required', 'boolean'],
        ]);

        $role = Role::findOrFail($validated['role_id']);

        if ($role->slug === 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'System Administrator permissions cannot be modified.',
            ], 422);
        }

        $permission = Permission::findOrFail($validated['permission_id']);
        if ($permission->slug === 'sidebar.customize.personal' && ! $validated['assigned']) {
            return response()->json([
                'success' => false,
                'message' => 'Personal sidebar customization is enabled for all staff roles.',
            ], 422);
        }

        if ($validated['assigned']) {
            $role->permissions()->syncWithoutDetaching([$validated['permission_id']]);
        } else {
            $role->permissions()->detach($validated['permission_id']);
        }

        Cache::flush();
        SidebarItem::clearCache();

        return response()->json([
            'success' => true,
            'message' => "Permission updated for role [{$role->name}].",
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->can('admin.roles.manage') || auth()->user()->isAdmin(), 403, 'Unauthorized to configure security matrix.');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:64'],
            'slug' => ['nullable', 'string', 'max:64', 'unique:roles,slug'],
            'description' => ['nullable', 'string', 'max:255'],
            'badge_color' => ['required', 'string', 'in:indigo,emerald,amber,purple,blue,rose'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,id'],
        ]);

        $slug = ! empty($validated['slug'])
            ? Str::slug($validated['slug'], '_')
            : Str::slug($validated['name'], '_');

        // Ensure unique slug fallback
        if (Role::where('slug', $slug)->exists()) {
            $slug .= '_'.time();
        }

        $role = Role::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'badge_color' => $validated['badge_color'],
            'is_system' => false,
        ]);

        $personalSidebarPermissionId = Permission::where('slug', 'sidebar.customize.personal')->value('id');
        $permissions = collect($validated['permissions'] ?? [])
            ->push($personalSidebarPermissionId)
            ->filter()
            ->unique()
            ->all();
        $role->permissions()->sync($permissions);

        return redirect()->route('admin.roles.index')->with('success', "Security Role [{$role->name}] established successfully.");
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        abort_unless(auth()->user()->can('admin.roles.manage') || auth()->user()->isAdmin(), 403, 'Unauthorized to configure security matrix.');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:64'],
            'description' => ['nullable', 'string', 'max:255'],
            'badge_color' => ['required', 'string', 'in:indigo,emerald,amber,purple,blue,rose'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,id'],
        ]);

        $role->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'badge_color' => $validated['badge_color'],
        ]);

        $personalSidebarPermissionId = Permission::where('slug', 'sidebar.customize.personal')->value('id');
        $permissions = collect($validated['permissions'] ?? [])
            ->push($personalSidebarPermissionId)
            ->filter()
            ->unique()
            ->all();
        $role->permissions()->sync($permissions);

        // Flush permissions cache for all users holding this role
        foreach ($role->users as $user) {
            $user->clearPermissionCache();
        }
        SidebarItem::clearCache();

        return redirect()->route('admin.roles.index')->with('success', "Role [{$role->name}] matrix and permissions updated.");
    }

    public function destroy(Role $role): RedirectResponse
    {
        abort_unless(auth()->user()->can('admin.roles.manage') || auth()->user()->isAdmin(), 403, 'Unauthorized to configure security matrix.');

        if ($role->is_system) {
            return redirect()->route('admin.roles.index')->with('error', "System core role [{$role->name}] is protected and cannot be deleted.");
        }

        $name = $role->name;

        // Clear cache for assigned users before detachment
        foreach ($role->users as $user) {
            $user->clearPermissionCache();
        }
        SidebarItem::clearCache();

        $role->permissions()->detach();
        $role->users()->detach();
        $role->delete();

        return redirect()->route('admin.roles.index')->with('success', "Role [{$name}] successfully removed.");
    }
}
