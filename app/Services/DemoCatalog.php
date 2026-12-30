<?php

namespace App\Services;

use App\Enums\Role;
use Database\Seeders\RbacSeeder;

final class DemoCatalog
{
    public const PASSWORD = 'Demo@123';

    // Public handles are not ERP role slugs or staff IDs.
    private const PROFILES = [
        'admin' => [null, 'Trace a job across departments', 'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z'],
        'production' => [Role::PRODUCTION_MANAGER, 'Track batches and components', 'M3 21V9l6 4V9l6 4 1-10h3l2 18z M7 17h1m3 0h1m3 0h1'],
        'inventory' => [Role::INVENTORY_CLERK, 'Review materials and movements', 'M12 2 2 7v10l10 5 10-5V7z M2 7l10 5 10-5 M12 12v10 M7 4.5l10 5'],
        'purchase' => [Role::PURCHASING_OFFICER, 'Follow supplier deliveries', 'M2 3h3l3 13h11l3-9H6 M10 20a1 1 0 1 1-2 0 1 1 0 1 1 2 0 M20 20a1 1 0 1 1-2 0 1 1 0 1 1 2 0'],
        'sales' => [Role::SALES_MANAGER, 'Compare orders and receivables', 'M3 3v18h18 M6 15l5-6 4 3 6-8 M16 4h5v5'],
        'hr' => [Role::HR_MANAGER, 'Check shifts and attendance', 'M15 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0 M3 21v-2q0-5 8-5t8 5v2 M17 5q5 2 1 6 M20 15q3 1 2 6'],
        'warehouse' => [Role::WAREHOUSE_MANAGER, 'Inspect bins and dispatches', 'M2 21V8l10-6 10 6v13 M6 21V10h12v11 M6 14h12 M6 18h12'],
        'projects' => [Role::PROJECT_MANAGER, 'Review milestones and builds', 'M3 5h7l2 3h9v12H3z M7 14l3 3 6-6'],
        'quality' => [Role::QUALITY_INSPECTOR, 'Inspect recipes and claims', 'M12 2 3 6v6q0 6 9 10 9-4 9-10V6z M8 12l3 3 5-6'],
        'rep' => [Role::SALES_REP, 'Follow customer orders', 'M3 5h18v14H3z M7 10h4 M7 14h7 M17 9v3'],
        'security' => [Role::SECURITY_GUARD, 'Review outbound gate passes', 'M5 10h14v11H5z M8 10V7a4 4 0 0 1 8 0v3 M12 14v3'],
    ];

    // Only named read projections are available, even for Admin Demo.
    private const MODULES = [
        'production' => ['Work orders', 'manufacturing.work_orders.view', 'Units completed'],
        'bom' => ['Bills of materials', 'manufacturing.bom.view', 'Cost per build (₹)'],
        'stock' => ['Inventory', 'inventory.view', 'Stock value (₹)'],
        'ledger' => ['Stock ledger', 'inventory.view', 'Movement value (₹)'],
        'purchase' => ['Purchase orders', 'purchasing.view', 'Order value (₹)'],
        'sales' => ['Sales orders', 'sales.order.view', 'Order value (₹)'],
        'finance' => ['Invoices', 'invoices.view', 'Invoice value (₹)'],
        'warehouse' => ['Dispatches', 'deliveries.view', 'Units shipped'],
        'gate' => ['Gate passes', 'deliveries.gate_pass.verify', 'Units cleared'],
        'hr' => ['Attendance', 'hrms.view', 'Hours worked'],
        'projects' => ['Projects', 'projects.view', 'Completion (%)'],
        'quality' => ['Warranty claims', 'warranties.view', 'Units inspected'],
        'crm' => ['Sales pipeline', 'crm.view', 'Opportunity value (₹)'],
    ];

    public static function profiles(): array
    {
        $roles = RbacSeeder::defaultRoles();
        $profiles = [];
        foreach (self::PROFILES as $handle => [$role, $description, $icon]) {
            $permissions = $role ? ($roles[$role->value]['permissions'] ?? []) : [];
            $modules = [];
            foreach (self::MODULES as $key => [$label, $permission, $metric]) {
                if (!$role || in_array($permission, $permissions, true)) {
                    $modules[$key] = compact('label', 'metric');
                }
            }
            $home = match ($handle) {
                'admin' => 'production', 'inventory' => 'stock', 'security' => 'gate',
                'rep' => 'crm', default => $handle,
            };
            if (isset($modules[$home])) {
                $profiles[$handle] = [
                    'name' => $role?->label() ?? 'Admin Demo',
                    'role' => $role?->value ?? 'demo_overview',
                    'email' => $handle.'@demo.example',
                    'description' => $description,
                    'icon' => $icon,
                    'modules' => [$home => $modules[$home]] + $modules,
                ];
            }
        }

        return $profiles;
    }
}
