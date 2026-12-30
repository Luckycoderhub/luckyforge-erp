<?php

use App\Models\SidebarItem;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sidebar_items')) {
            return;
        }

        DB::table('sidebar_items')->where('route', 'manufacturing.boms.index')->update([
            'section_label' => 'Manufacturing & Production',
            'permission' => 'manufacturing.bom.view',
            'roles' => null,
        ]);
        DB::table('sidebar_items')->where('route', 'manufacturing.plans.index')->update([
            'section_label' => 'Manufacturing & Production',
            'permission' => 'manufacturing.view',
            'roles' => null,
        ]);
        DB::table('sidebar_items')->where('route', 'manufacturing.orders.index')->update([
            'section_label' => 'Manufacturing & Production',
            'permission' => 'manufacturing.work_orders.view',
            'roles' => null,
        ]);
        DB::table('sidebar_items')->where('route', 'manufacturing.kanban.index')->update([
            'section_label' => 'Manufacturing & Production',
            'permission' => 'manufacturing.kanban.execute',
            'roles' => null,
        ]);
        DB::table('sidebar_items')->where('route', 'admin.sidebar.index')->update([
            'permission' => 'sidebar.manage.global',
        ]);

        SidebarItem::clearCache();
    }

    public function down(): void
    {
        if (! Schema::hasTable('sidebar_items')) {
            return;
        }

        $restrictedRoles = json_encode(['admin', 'production_manager']);

        DB::table('sidebar_items')->where('route', 'manufacturing.boms.index')->update([
            'section_label' => 'Manufacturing',
            'permission' => 'manufacturing.bom.manage',
            'roles' => $restrictedRoles,
        ]);
        DB::table('sidebar_items')->where('route', 'manufacturing.plans.index')->update([
            'section_label' => 'Manufacturing',
            'permission' => 'manufacturing.view',
            'roles' => $restrictedRoles,
        ]);
        DB::table('sidebar_items')->where('route', 'manufacturing.orders.index')->update([
            'section_label' => 'Manufacturing',
            'permission' => 'manufacturing.order.create',
            'roles' => $restrictedRoles,
        ]);
        DB::table('sidebar_items')->where('route', 'manufacturing.kanban.index')->update([
            'section_label' => 'Manufacturing',
            'permission' => 'manufacturing.kanban.execute',
            'roles' => $restrictedRoles,
        ]);
        DB::table('sidebar_items')->where('route', 'admin.sidebar.index')->update([
            'permission' => 'admin.sidebar.manage',
        ]);

        SidebarItem::clearCache();
    }
};
