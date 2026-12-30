<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SidebarItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'section_label',
        'section_color',
        'label',
        'route',
        'route_pattern',
        'tooltip',
        'icon',
        'permission',
        'roles',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'roles' => 'array',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Clear sidebar navigation cache whenever an item is created/updated/deleted or roles change.
     */
    protected static function booted(): void
    {
        static::saved(function () {
            static::clearCache();
        });
        static::deleted(function () {
            static::clearCache();
        });
    }

    /**
     * Purge all sidebar navigation caches.
     */
    public static function clearCache(?User $user = null): void
    {
        Cache::forget('sidebar_structured_nav_all');
        if ($user && $user->exists) {
            Cache::forget("sidebar_tree_user_{$user->id}");
        }
        $v = (int) Cache::get('sidebar_nav_version', 1);
        Cache::put('sidebar_nav_version', $v + 1, 86400 * 30);
    }

    /**
     * Native vector SVG fallback for animated icon failure.
     */
    public function getIconEmoji(): string
    {
        return $this->getIconSvg();
    }

    /**
     * Map icon code -> UseAnimations registry key (lottie-web animations in resources/js/animations/).
     * Returns null when no animation is registered for this icon.
     */
    public function getAnimationIcon(): ?string
    {
        $map = [
            'cal' => 'calendar',
            'kanban' => 'activity',
            'trendup' => 'trending-up',
            'trend' => 'trending-up',
            'truck' => 'truck',
            'receipt' => 'archive',
            'shield' => 'shield',
            'users' => 'users',
            'user' => 'user',
            'cog' => 'settings',
            'sliders' => 'settings',
            'alert' => 'alert-circle',
            'cube' => 'package',
            'bag' => 'package',
            'clip' => 'edit',
        ];

        return $map[$this->icon] ?? null;
    }

    /**
     * Resolve crisp monochrome vector SVG for sidebar item.
     */
    public static function resolveIconSvg(?string $icon = '', ?string $route = ''): string
    {
        $icon = strtolower($icon ?? '');
        $route = strtolower($route ?? '');

        if ($icon !== '' && Schema::hasTable('custom_svg_icons')) {
            $customIcons = Cache::remember('custom_svg_icon_registry', 3600, fn () => CustomSvgIcon::all()->keyBy('slug')
            );
            if ($customIcon = $customIcons->get($icon)) {
                return $customIcon->toSvg();
            }
        }

        // SVG Definitions (stroke-width: 1.75, stroke: currentColor, fill: none)
        if (str_contains($icon, 'dashboard') || str_contains($route, 'home') || str_contains($route, 'dashboard')) {
            return '<svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/></svg>';
        }
        if (str_contains($icon, 'cal') || str_contains($route, 'calendar')) {
            return '<svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>';
        }
        if (str_contains($icon, 'crm') || str_contains($icon, 'kanban') || str_contains($route, 'pipeline') || str_contains($route, 'lead')) {
            return '<svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>';
        }
        if (str_contains($icon, 'order') || str_contains($icon, 'bag') || str_contains($route, 'sales.orders')) {
            return '<svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>';
        }
        if (str_contains($icon, 'truck') || str_contains($route, 'deliver') || str_contains($route, 'gate_pass')) {
            return '<svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.62l-3.48-4.35A1 1 0 0 0 17.52 8H14"/><circle cx="17" cy="18.5" r="2.5"/><circle cx="7" cy="18.5" r="2.5"/></svg>';
        }
        if (str_contains($icon, 'invoice') || str_contains($icon, 'receipt') || str_contains($route, 'invoice') || str_contains($route, 'credit_note')) {
            return '<svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M14 8H8M16 12H8M12 16H8"/></svg>';
        }
        if (str_contains($icon, 'box') || str_contains($icon, 'warehouse') || str_contains($icon, 'cube') || str_contains($route, 'inventory')) {
            return '<svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5M12 22V12"/></svg>';
        }
        if (str_contains($icon, 'factory') || str_contains($icon, 'cpu') || str_contains($route, 'manufacturing')) {
            return '<svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M2 20a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V8l-7 5V8l-7 5V4a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/><path d="M18 18h.01M14 18h.01M10 18h.01M6 18h.01"/></svg>';
        }
        if (str_contains($icon, 'cart') || str_contains($route, 'purchasing')) {
            return '<svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/></svg>';
        }
        if (str_contains($icon, 'user') || str_contains($icon, 'hrms') || str_contains($route, 'hrms') || str_contains($route, 'employee')) {
            return '<svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>';
        }
        if (str_contains($icon, 'shield') || str_contains($icon, 'lock') || str_contains($route, 'role')) {
            return '<svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/></svg>';
        }
        if (str_contains($icon, 'wrench') || str_contains($icon, 'service') || str_contains($route, 'service') || str_contains($route, 'ticket')) {
            return '<svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>';
        }
        if (str_contains($icon, 'expense') || str_contains($route, 'expense')) {
            return '<svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M17 9V7a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2m2 4h10a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2H9a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>';
        }

        // Default clean document glyph
        return '<svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/></svg>';
    }

    public function getIconSvg(): string
    {
        return static::resolveIconSvg($this->icon, $this->route_name ?? $this->route);
    }

    public function getIconSvgAttribute(): string
    {
        return $this->getIconSvg();
    }

    public function getTitleAttribute(): string
    {
        return $this->label;
    }

    public function setTitleAttribute($value): void
    {
        $this->attributes['label'] = $value;
    }

    public function getNameAttribute(): string
    {
        return $this->label;
    }

    public function getSectionAttribute(): string
    {
        return $this->section_label ?? 'Navigation';
    }

    public function setSectionAttribute($value): void
    {
        $this->attributes['section_label'] = $value;
    }

    public function getRouteNameAttribute(): string
    {
        return $this->route;
    }

    public function setRouteNameAttribute($value): void
    {
        $this->attributes['route'] = $value;
    }

    public function getUrlPatternAttribute(): ?string
    {
        return $this->route_pattern;
    }

    public function setUrlPatternAttribute($value): void
    {
        $this->attributes['route_pattern'] = $value;
    }

    public function getMatchAttribute(): array
    {
        return $this->route_pattern ? explode('|', $this->route_pattern) : [$this->route];
    }

    public function getBadgeAttribute(): ?string
    {
        return $this->tooltip;
    }

    public function setBadgeAttribute($value): void
    {
        $this->attributes['tooltip'] = $value;
    }

    public function getRequiredPermissionAttribute(): ?string
    {
        return $this->permission;
    }

    public function setRequiredPermissionAttribute($value): void
    {
        $this->attributes['permission'] = $value;
    }

    /**
     * Get structured navigation array filtered by the given user's permissions and roles.
     */
    public static function getStructuredNav(?User $user = null): array
    {
        // Auto-seed if the table has no records
        if (static::count() === 0) {
            static::resetToDefaults();
        }

        $userId = $user?->id ?? 'guest';
        $v = Cache::get('sidebar_nav_version', 1);
        $cacheKey = "sidebar_tree_user_{$userId}_v{$v}";

        if (app()->runningUnitTests()) {
            return static::buildStructuredNav($user);
        }

        return Cache::remember($cacheKey, 3600, fn () => static::buildStructuredNav($user));
    }

    /**
     * Build the filtered navigation tree from DB records.
     */
    protected static function buildStructuredNav(?User $user = null): array
    {
        $items = static::active()->ordered()->get();
        $preferences = $user
            ? $user->sidebarPreferences()->get()->keyBy('sidebar_item_id')
            : collect();

        if ($user) {
            $items = $items->sortBy(function (SidebarItem $item) use ($preferences) {
                $preference = $preferences->get($item->id);

                return $preference?->custom_sort_order ?? $item->sort_order;
            })->values();
        }

        $sections = [];
        foreach ($items as $item) {
            // Permission & Role Check
            if ($user) {
                if (! $user->isAdmin()) {
                    // Role check
                    if (! empty($item->roles) && ! $user->hasRole(...$item->roles)) {
                        continue;
                    }
                    // Permission check
                    if (! empty($item->permission) && ! $user->can($item->permission)) {
                        continue;
                    }
                }
            } else {
                if (! empty($item->permission) || ! empty($item->roles)) {
                    continue;
                }
            }

            if ($user && $preferences->get($item->id)?->is_hidden) {
                continue;
            }

            $secKey = $item->section_label ?? '__root__';
            if (! isset($sections[$secKey])) {
                $sections[$secKey] = [
                    'label' => $item->section_label,
                    'color' => $item->section_color ?? '#6366f1',
                    'roles' => $item->roles,
                    'items' => [],
                ];
            }

            $sections[$secKey]['items'][] = $item;
        }

        return array_values($sections);
    }

    /**
     * Sidebar entries that a user may personalize, regardless of their hidden preference.
     */
    public static function getPersonalizableItems(User $user): Collection
    {
        return static::active()->ordered()->get()->filter(function (SidebarItem $item) use ($user) {
            if ($user->isAdmin()) {
                return true;
            }

            if (! empty($item->roles) && ! $user->hasRole(...$item->roles)) {
                return false;
            }

            return empty($item->permission) || $user->can($item->permission);
        })->values();
    }

    /**
     * Factory default items array.
     */
    public static function defaultItems(): array
    {
        $defaults = [];
        $order = 10;

        $add = function (
            ?string $section,
            ?string $color,
            string $label,
            string $route,
            string $pattern,
            string $tooltip,
            string $icon,
            ?string $perm = null,
            ?array $roles = null
        ) use (&$defaults, &$order) {
            $defaults[] = [
                'section_label' => $section,
                'section_color' => $color,
                'label' => $label,
                'route' => $route,
                'route_pattern' => $pattern,
                'tooltip' => $tooltip,
                'icon' => $icon,
                'permission' => $perm,
                'roles' => $roles,
                'sort_order' => $order,
                'is_active' => true,
            ];
            $order += 10;
        };

        // Root / Overview
        $add(null, null, 'Dashboard', 'dashboard', 'dashboard', 'Executive Dashboard', 'home', null, null);
        $add(null, null, 'Operations Calendar', 'calendar.index', 'calendar.*', 'Operational Calendar', 'cal', null, null);

        // CRM & Pipeline
        $add('CRM & Pipeline', '#ec4899', 'CRM Performance Bento', 'crm.dashboard', 'crm.dashboard', 'CRM Analytics & Rep Leaderboard', 'pipeline', 'crm.view', ['admin', 'sales_rep', 'sales_manager']);
        $add('CRM & Pipeline', '#ec4899', 'Deals Pipeline (Kanban)', 'crm.pipeline', 'crm.pipeline', 'Interactive Opportunity Kanban', 'kanban', 'crm.view', ['admin', 'sales_rep', 'sales_manager']);
        $add('CRM & Pipeline', '#ec4899', 'Leads & Accounts', 'crm.leads.index', 'crm.leads.*', 'Enterprise Lead Directory', 'lead', 'crm.view', ['admin', 'sales_rep', 'sales_manager']);
        $add('CRM & Pipeline', '#ec4899', 'Activity Calendar', 'crm.calendar.index', 'crm.calendar.*', 'Sales & Deal Velocity Calendar', 'cal', 'crm.view', ['admin', 'sales_rep', 'sales_manager']);

        // Sales & Fulfillment
        $add('Sales & Fulfillment', '#f43f5e', 'Sales Orders', 'sales.orders.index', 'sales.orders.*', 'Sales Orders Registry', 'trendup', 'sales.order.view', ['admin', 'sales_rep', 'sales_manager']);
        $add('Sales & Fulfillment', '#f43f5e', 'Delivery Notes', 'sales.deliveries.index', 'sales.deliveries.*', 'Dispatched Goods & Packing Slips', 'truck', 'deliveries.view', ['admin', 'sales_rep', 'sales_manager']);
        $add('Sales & Fulfillment', '#f43f5e', 'Reprint Approvals', 'sales.reprint-requests.index', 'sales.reprint-requests.*', 'Document Reprint Governance Queue', 'receipt', 'deliveries.reprint.approve', ['admin', 'sales_manager']);
        $add('Sales & Fulfillment', '#f43f5e', 'Warranties & Service', 'sales.warranties.index', 'sales.warranties.*', 'Customer Warranties & Service', 'shield', 'warranties.view', ['admin', 'sales_rep', 'sales_manager']);

        // Field Service & Machine Maintenance
        $add('Field Service', '#f59e0b', 'Breakdown Job Cards', 'services.tickets.index', 'services.tickets.*', 'Industrial Machine Breakdown Work Orders', 'wrench', 'services.view', null);
        $add('Field Service', '#f59e0b', 'Customer Equipment', 'services.equipment.index', 'services.equipment.*', 'Customer Assets, Machinery & AMC Registry', 'box', 'services.view', null);
        $add('Field Service', '#f59e0b', 'Service Labor Catalog', 'services.catalog.index', 'services.catalog.*', 'Service Rates & Diagnostic Packages', 'doc', 'services.catalog.manage', null);

        // Finance & Statutory Accounting
        $add('Finance & Billing', '#10b981', 'Credit & Debit Notes', 'finance.credit-notes.index', 'finance.credit-notes.*', 'Credit Notes, Debit Notes & Tax Adjustments', 'receipt', 'finance.credit_note.view', ['admin', 'sales_rep', 'sales_manager']);
        $add('Finance & Billing', '#10b981', 'Expense Claims', 'finance.expenses.index', 'finance.expenses.*', 'Employee Outlays & Reimbursements Audit', 'receipt', 'expenses.view', null);

        // Logistics & Gate Pass
        $add('Logistics & Gate Pass', '#06b6d4', 'Security Gate Desk', 'logistics.gate-pass.index', 'logistics.gate-pass.*', 'Physical Vehicle Exit & Gate Pass Clearance', 'truck', 'deliveries.gate_pass.verify', ['admin', 'security_guard', 'warehouse_manager', 'inventory_clerk', 'sales_manager']);

        // Manufacturing
        $add('Manufacturing & Production', '#f59e0b', 'BOMs (Recipes)', 'manufacturing.boms.index', 'manufacturing.boms.*', 'Bills of Materials (Recipes)', 'doc', 'manufacturing.bom.view', null);
        $add('Manufacturing & Production', '#f59e0b', 'Production Plans (MRP)', 'manufacturing.plans.index', 'manufacturing.plans.*', 'Production Plans (MRP)', 'cal', 'manufacturing.view', null);
        $add('Manufacturing & Production', '#f59e0b', 'Work Orders (MO)', 'manufacturing.orders.index', 'manufacturing.orders.*', 'Manufacturing Orders', 'flask', 'manufacturing.work_orders.view', null);
        $add('Manufacturing & Production', '#f59e0b', 'Work Center Kanban', 'manufacturing.kanban.index', 'manufacturing.kanban.*', 'Shop-Floor Kanban', 'kanban', 'manufacturing.kanban.execute', null);

        // Purchasing
        $add('Purchasing', '#0ea5e9', 'Purchase Orders', 'purchasing.orders.index', 'purchasing.orders.*', 'Purchase Orders', 'bag', 'purchasing.view', ['admin', 'purchasing_officer']);
        $add('Purchasing', '#0ea5e9', 'Material Shortages', 'purchasing.requests.index', 'purchasing.requests.*', 'Material Requisitions', 'clip', 'purchasing.request.create', ['admin', 'purchasing_officer']);

        // Inventory
        $add('Inventory', '#10b981', 'Warehouses', 'inventory.warehouses.index', 'inventory.warehouses.*', 'Warehouse Facilities', 'wh', 'inventory.view', ['admin', 'inventory_clerk', 'production_manager', 'warehouse_manager']);
        $add('Inventory', '#10b981', 'Stock Ledger Audit', 'inventory.ledger.index', 'inventory.ledger.*', 'Stock Movement Ledger', 'list', 'inventory.view', ['admin', 'inventory_clerk', 'production_manager', 'warehouse_manager']);
        $add('Inventory', '#10b981', 'Stock Adjustments', 'inventory.adjustments.create', 'inventory.adjustments.*', 'Cycle Count Adjustments', 'sliders', 'inventory.adjust', ['admin', 'inventory_clerk', 'production_manager', 'warehouse_manager']);
        $add('Inventory', '#10b981', 'Bin Relocations', 'inventory.transfers.index', 'inventory.transfers.*', 'Internal Bin-to-Bin Relocation', 'swap', 'inventory.transfer', ['admin', 'inventory_clerk', 'production_manager', 'warehouse_manager']);
        $add('Inventory', '#10b981', 'Min-Max Reorder Rules', 'inventory.reorder-rules.index', 'inventory.reorder-rules.*', 'Min-Max Reorder Rules', 'trend', 'inventory.view', ['admin', 'inventory_clerk', 'production_manager', 'warehouse_manager']);
        $add('Inventory', '#10b981', 'Barcode Scanner', 'inventory.barcode.scanner', 'inventory.barcode.*', 'Barcode & QR Scanner Terminal', 'barcode', 'inventory.barcode.manage', ['admin', 'inventory_clerk', 'production_manager', 'warehouse_manager']);

        // Projects
        $add('Projects', '#8b5cf6', 'Projects & Tasks', 'projects.index', 'projects.*', 'Projects & Tasks', 'clip', 'projects.view', ['admin', 'project_manager', 'production_manager']);

        // Workforce & HRMS
        $add('Workforce & HRMS', '#8b5cf6', 'My Workspace', 'hrms.my-workspace', 'hrms.my-workspace*', 'Self-Service Shift Clock & Personal Heatmap', 'user', 'hrms.workspace', null);
        $add('Workforce & HRMS', '#8b5cf6', 'HR Command Center', 'hrms.dashboard', 'hrms.dashboard', 'Executive Workforce Analytics & Live Roster', 'wh', 'hrms.view', ['admin']);
        $add('Workforce & HRMS', '#8b5cf6', 'Employee Directory', 'hrms.employees.index', 'hrms.employees.*', 'Complete Employee Master Profiles', 'users', 'hrms.view', ['admin']);
        $add('Workforce & HRMS', '#8b5cf6', 'Attendance Roster', 'hrms.attendance.index', 'hrms.attendance.*', 'Live Check-in Roster & Timesheets', 'clock', 'hrms.attendance.manage', ['admin']);
        $add('Workforce & HRMS', '#8b5cf6', 'Task Delegation Board', 'hrms.tasks.index', 'hrms.tasks.*', 'Cross-Department Task Delegation Kanban', 'kanban', 'hrms.tasks.manage', ['admin']);
        $add('Workforce & HRMS', '#8b5cf6', 'Departments & Structure', 'hrms.departments.index', 'hrms.departments.*', 'Departments and Designations Org Structure', 'ruler', 'hrms.departments.manage', ['admin']);
        $add('Workforce & HRMS', '#8b5cf6', 'Statutory Payroll', 'hrms.payroll.index', 'hrms.payroll.*', 'Statutory Payroll Register & Payslip Generation', 'receipt', 'hrms.view', ['admin']);
        $add('Workforce & HRMS', '#8b5cf6', 'Leave Management', 'hrms.leaves.index', 'hrms.leaves.*', 'Leave Policies, Balances & Approvals', 'cal', 'hrms.leaves.apply', null);
        $add('Workforce & HRMS', '#8b5cf6', 'Shifts & Geofences', 'hrms.shifts.index', 'hrms.shifts.*', 'Shift Timings & Office Geofence Perimeters', 'clock', 'hrms.shifts.manage', ['admin']);
        $add('Workforce & HRMS', '#8b5cf6', 'Disciplinary Fines', 'hrms.fines.index', 'hrms.fines.*', 'Employee Fines & Payroll Penalty Deductions', 'alert', 'hrms.fines.manage', ['admin']);
        $add('Workforce & HRMS', '#8b5cf6', 'Grievance Desk', 'hrms.grievances.index', 'hrms.grievances.*', 'Confidential Employee Grievance & Complaint Desk', 'shield', 'hrms.grievances.submit', null);

        // Master Data
        $add('Master Data', '#14b8a6', 'Products Catalogue', 'master-data.products.index', 'master-data.products.*', 'Products Master Catalogue', 'cube', 'master_data.products.manage', ['admin']);
        $add('Master Data', '#14b8a6', 'Units of Measure', 'master-data.uoms.index', 'master-data.uoms.*', 'Units of Measure', 'ruler', 'master_data.products.manage', ['admin']);
        $add('Master Data', '#14b8a6', 'Partners (Customers/Vendors)', 'master-data.partners.index', 'master-data.partners.*', 'Commercial Partners', 'users', 'master_data.partners.manage', ['admin']);
        $add('Master Data', '#14b8a6', 'Warranty Policies', 'master-data.warranty-plans.index', 'master-data.warranty-plans.*', 'Warranty Master Policies', 'shield', 'master_data.products.manage', ['admin']);

        // Administration
        $add('Administration', '#6366f1', 'Sidebar Studio', 'admin.sidebar.index', 'admin.sidebar.*', 'Reorder & Customize Navigation Studio', 'sliders', 'sidebar.manage.global', ['admin']);
        $add('Administration', '#6366f1', 'Roles & Permissions', 'admin.roles.index', 'admin.roles.*', 'Role & Permission Matrix', 'shield', 'admin.roles.manage', ['admin']);
        $add('Administration', '#6366f1', 'User Directory', 'admin.users.index', 'admin.users.*', 'User Management & Role Assignment', 'user', 'admin.users.manage', ['admin']);
        $add('Administration', '#6366f1', 'Admin Settings', 'admin.settings.edit', 'admin.settings.edit', 'Company & Document Settings', 'cog', 'admin.settings.manage', ['admin']);
        $add('Administration', '#6366f1', 'E-Invoice Gateway', 'admin.settings.einvoice', 'admin.settings.einvoice*', 'GST E-Invoice & E-Way Bill Gateway', 'receipt', 'admin.settings.manage', ['admin']);
        $add('Administration', '#6366f1', 'Tax Rates (GST)', 'admin.settings.tax-rates.index', 'admin.settings.tax-rates.*|settings.tax-rates.*', 'Statutory GST Tax Rates & Slabs', 'percent', 'master_data.taxes.manage', ['admin']);
        $add('Administration', '#6366f1', 'Error Pages & Media', 'admin.settings.error-pages.index', 'admin.settings.error-pages.*', 'Customizable Error Views, Images & Videos', 'alert', 'admin.settings.manage', ['admin']);
        $add('Administration', '#6366f1', 'Audit Logs & History', 'admin.audit-logs.index', 'admin.audit-logs.*', 'System Audit Logs', 'clock', 'admin.audit.view', ['admin']);

        // System
        $add('System', '#64748b', 'System Guide', 'system.guide', 'system.guide', 'ERP Operations Manual', 'book', null, null);

        return $defaults;
    }

    /**
     * Replace navigation items with factory defaults.
     */
    public static function resetToDefaults(): void
    {
        DB::transaction(function (): void {
            static::query()->delete();

            foreach (static::defaultItems() as $item) {
                static::create($item);
            }
        });

        static::clearCache();
    }
}
