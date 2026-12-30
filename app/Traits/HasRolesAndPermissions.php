<?php

namespace App\Traits;

use App\Models\Role;
use App\Models\SidebarItem;
use Database\Seeders\RbacSeeder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Cache;

trait HasRolesAndPermissions
{
    /**
     * The roles assigned to the user.
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_user');
    }

    /**
     * Check if user possesses given role(s), accepting string slugs, Enums, arrays, or variadic arguments.
     * Checks both the legacy 'role' column/enum AND the 'roles' relationship.
     * System administrators automatically satisfy all role checks.
     */
    public function hasRole(mixed ...$roles): bool
    {
        $normalized = [];
        foreach ($roles as $role) {
            if (is_array($role)) {
                foreach ($role as $r) {
                    $normalized[] = $r instanceof \BackedEnum ? (string) $r->value : (string) $r;
                }
            } elseif ($role instanceof \BackedEnum) {
                $normalized[] = (string) $role->value;
            } elseif ($role !== null) {
                $normalized[] = (string) $role;
            }
        }

        // 1. Direct user role column check (enum or string on users table)
        if (isset($this->role)) {
            $currentRole = $this->role instanceof \BackedEnum ? (string) $this->role->value : (string) $this->role;
            if ($currentRole === 'admin') {
                return true;
            }
            if (in_array($currentRole, $normalized, true)) {
                return true;
            }
        }

        // 2. RBAC BelongsToMany relation check
        if ($this->exists) {
            $assignedSlugs = $this->relationLoaded('roles')
                ? $this->roles->pluck('slug')->all()
                : $this->roles()->pluck('slug')->all();

            if (in_array('admin', $assignedSlugs, true)) {
                return true;
            }

            if (! empty(array_intersect($assignedSlugs, $normalized))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if the user has a specific permission.
     * Admins bypass all permission checks.
     */
    public function hasPermission(string $permissionSlug): bool
    {
        // System Admin bypasses all checks
        if ($this->hasRole('admin')) {
            return true;
        }

        if (! $this->exists) {
            return false;
        }

        $aliases = [
            // CRM
            'crm.manage_leads' => 'crm.lead.create',
            'crm.lead.create' => 'crm.manage_leads',
            // Sales Orders
            'sales.view' => 'sales.order.view',
            'sales.order.view' => 'sales.view',
            'sales.create_order' => 'sales.order.create',
            'sales.order.create' => 'sales.create_order',
            'sales.confirm_order' => 'sales.order.confirm',
            'sales.order.confirm' => 'sales.confirm_order',
            'sales.order.allocate' => 'sales.order.confirm',
            'sales.delivery.dispatch' => 'deliveries.dispatch',
            'sales.dispatch_delivery' => 'deliveries.dispatch',
            'deliveries.dispatch' => 'sales.dispatch_delivery',
            // Logistics
            'deliveries.view' => 'sales.view',
            // Invoices & Billing
            'sales.create_invoice' => 'invoices.create',
            'invoices.create' => 'sales.create_invoice',
            'invoices.view' => 'sales.view',
            // Warranties
            'warranty.view' => 'warranties.view',
            'warranties.view' => 'warranty.view',
            'warranty.create_claim' => 'warranties.claim.create',
            'warranties.claim.create' => 'warranty.create_claim',
            'warranty.process_claim' => 'warranties.claim.resolve',
            'warranties.claim.resolve' => 'warranty.process_claim',
            'warranty.invoice_claim' => 'invoices.create',
            'warranty.manage_plans' => 'master_data.products.manage',
            // Inventory
            'inventory.adjust' => 'inventory.adjust_stock',
            'inventory.adjust_stock' => 'inventory.adjust',
            'inventory.relocate_bins' => 'inventory.transfer',
            'inventory.transfer' => 'inventory.relocate_bins',
            'inventory.locations.manage' => 'inventory.manage_locations',
            'inventory.manage_locations' => 'inventory.locations.manage',
            'inventory.view_ledger' => 'inventory.view',
            // Manufacturing
            'manufacturing.create_mo' => 'manufacturing.work_orders.create',
            'manufacturing.order.create' => 'manufacturing.work_orders.create',
            'manufacturing.update_kanban' => 'manufacturing.kanban.execute',
            'manufacturing.kanban.execute' => 'manufacturing.update_kanban',
            'manufacturing.kanban.update' => 'manufacturing.kanban.execute',
            'manufacturing.complete_operation' => 'manufacturing.kanban.execute',
            // Purchasing
            'purchasing.create_po' => 'purchasing.order.manage',
            'purchasing.order.manage' => 'purchasing.create_po',
            'purchasing.approve_po' => 'purchasing.order.manage',
            'purchasing.receive_goods' => 'purchasing.receipt.process',
            'purchasing.receipt.process' => 'purchasing.receive_goods',
            'purchasing.manage_vendors' => 'master_data.partners.manage',
            // Administration
            'admin.view_audit_logs' => 'admin.audit.view',
            'admin.audit.view' => 'admin.view_audit_logs',
            'admin.manage_settings' => 'admin.settings.manage',
            'admin.settings.manage' => 'admin.manage_settings',
            'admin.manage_roles' => 'admin.roles.manage',
            'admin.roles.manage' => 'admin.manage_roles',
            'admin.manage_users' => 'admin.users.manage',
            'admin.users.manage' => 'admin.manage_users',
        ];

        $targetSlugs = [$permissionSlug];
        if (isset($aliases[$permissionSlug])) {
            $targetSlugs[] = $aliases[$permissionSlug];
        }

        $fetchPermissions = function () {
            $roles = $this->roles()->with('permissions')->get();
            $perms = $roles->pluck('permissions')
                ->flatten()
                ->pluck('slug')
                ->unique()
                ->values()
                ->toArray();

            if ($roles->isEmpty() && isset($this->role)) {
                $roleSlug = $this->role instanceof \BackedEnum ? $this->role->value : (string) $this->role;
                $legacyRole = Role::where('slug', $roleSlug)->with('permissions')->first();
                if ($legacyRole && $legacyRole->permissions->isNotEmpty()) {
                    $perms = $legacyRole->permissions->pluck('slug')->unique()->values()->toArray();
                } elseif (Role::count() === 0) {
                    $defaultRoles = RbacSeeder::defaultRoles();
                    if (isset($defaultRoles[$roleSlug])) {
                        $perms = $defaultRoles[$roleSlug]['permissions'];
                    }
                }
            }

            return $perms;
        };

        // Cache permissions per user for 60 minutes to eliminate DB query overhead (bypass in tests)
        $permissions = app()->runningUnitTests()
            ? $fetchPermissions()
            : Cache::remember("user_{$this->id}_permissions", 3600, $fetchPermissions);

        foreach ($targetSlugs as $slug) {
            if (in_array($slug, $permissions, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if user has any of the given permissions.
     */
    public function hasAnyPermission(string ...$permissionSlugs): bool
    {
        if ($this->hasRole('admin')) {
            return true;
        }

        foreach ($permissionSlugs as $slug) {
            if ($this->hasPermission($slug)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Clear cached permissions for this user.
     */
    public function clearPermissionCache(): void
    {
        if ($this->exists) {
            Cache::forget("user_{$this->id}_permissions");
            Cache::forget("sidebar_tree_user_{$this->id}");
            if (class_exists(SidebarItem::class)) {
                SidebarItem::clearCache($this);
            }
        }
    }

    /**
     * Assign one or more roles to the user.
     */
    public function assignRole(mixed ...$roles): self
    {
        foreach ($roles as $role) {
            if ($role instanceof Role) {
                $roleModel = $role;
            } elseif ($role instanceof \BackedEnum) {
                $roleModel = Role::where('slug', $role->value)->first();
            } else {
                $roleModel = Role::where('slug', (string) $role)->first();
            }

            if ($roleModel && ! $this->roles()->where('roles.id', $roleModel->id)->exists()) {
                $this->roles()->attach($roleModel->id);
            }
        }

        $this->clearPermissionCache();
        $this->unsetRelation('roles');

        return $this;
    }

    /**
     * Remove one or more roles from the user.
     */
    public function removeRole(mixed ...$roles): self
    {
        foreach ($roles as $role) {
            $roleId = null;
            if ($role instanceof Role) {
                $roleId = $role->id;
            } elseif ($role instanceof \BackedEnum) {
                $roleId = Role::where('slug', $role->value)->value('id');
            } else {
                $roleId = Role::where('slug', (string) $role)->value('id');
            }

            if ($roleId) {
                $this->roles()->detach($roleId);
            }
        }

        $this->clearPermissionCache();
        $this->unsetRelation('roles');

        return $this;
    }
}
