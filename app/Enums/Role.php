<?php

namespace App\Enums;

enum Role: string
{
    case ADMIN = 'admin';
    case PRODUCTION_MANAGER = 'production_manager';
    case PURCHASING_OFFICER = 'purchasing_officer';
    case SALES_REP = 'sales_rep';
    case SALES_MANAGER = 'sales_manager';
    case PROJECT_MANAGER = 'project_manager';
    case INVENTORY_CLERK = 'inventory_clerk';
    case WAREHOUSE_MANAGER = 'warehouse_manager';
    case SECURITY_GUARD = 'security_guard';
    case HR_MANAGER = 'hr_manager';
    case QUALITY_INSPECTOR = 'quality_inspector';

    public function label(): string
    {
        return match ($this) {
            self::ADMIN => 'System Administrator',
            self::PRODUCTION_MANAGER => 'Production Manager',
            self::PURCHASING_OFFICER => 'Purchasing Officer',
            self::SALES_REP => 'Sales Representative',
            self::SALES_MANAGER => 'Sales Manager',
            self::PROJECT_MANAGER => 'Project Manager',
            self::INVENTORY_CLERK => 'Inventory Clerk',
            self::WAREHOUSE_MANAGER => 'Warehouse Manager',
            self::SECURITY_GUARD => 'Security Guard',
            self::HR_MANAGER => 'HR Manager',
            self::QUALITY_INSPECTOR => 'Quality Inspector',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::ADMIN => 'danger',
            self::PRODUCTION_MANAGER => 'brand',
            self::PURCHASING_OFFICER => 'warning',
            self::SALES_REP => 'success',
            self::SALES_MANAGER => 'brand',
            self::PROJECT_MANAGER => 'info',
            self::INVENTORY_CLERK => 'neutral',
            self::WAREHOUSE_MANAGER => 'brand',
            self::SECURITY_GUARD => 'neutral',
            self::HR_MANAGER => 'brand',
            self::QUALITY_INSPECTOR => 'danger',
        };
    }
}