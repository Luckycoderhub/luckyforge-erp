<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Master Permissions Definition
        $permissions = self::defaultPermissions();
        $permissionModels = [];
        foreach ($permissions as $p) {
            $permissionModels[$p['slug']] = Permission::updateOrCreate(
                ['slug' => $p['slug']],
                $p
            );
        }

        // 2. Roles Definition
        $roles = self::defaultRoles();

        foreach ($roles as $r) {
            $perms = $r['permissions'];
            if ($r['slug'] !== 'admin') {
                $perms[] = 'sidebar.customize.personal';
            }
            unset($r['permissions']);

            $role = Role::updateOrCreate(['slug' => $r['slug']], $r);

            $permIds = [];
            foreach ($perms as $pSlug) {
                if (isset($permissionModels[$pSlug])) {
                    $permIds[] = $permissionModels[$pSlug]->id;
                }
            }
            $role->permissions()->sync($permIds);
        }

        Permission::whereIn('slug', [
            'manufacturing.bom.manage',
            'manufacturing.manage_boms',
            'manufacturing.order.create',
            'admin.sidebar.manage',
        ])->delete();

        // 3. User Role Assignment
        $userRoleMap = [
            'admin@enterprise.local' => ['admin'],
            'hr@enterprise.local' => ['hr_manager'],
            'sales@enterprise.local' => ['sales_rep'],
            'production@enterprise.local' => ['production_manager'],
            'inventory@enterprise.local' => ['inventory_clerk'],
            'purchasing@enterprise.local' => ['purchasing_officer'],
            'admin@erp.local' => ['admin'],
            'admin@luckyforge.local' => ['admin'],
            'production@erp.local' => ['production_manager'],
            'inventory@erp.local' => ['inventory_clerk'],
            'sales@erp.local' => ['sales_rep'],
            'purchasing@erp.local' => ['purchasing_officer'],
            'projects@erp.local' => ['project_manager'],
            'rohan.verma@luckyforge.local' => ['project_manager'],
            'pooja.patel@luckyforge.local' => ['sales_rep'],
            'vikram.malhotra@luckyforge.local' => ['quality_inspector'],
            'sneha.kulkarni@luckyforge.local' => ['hr_manager'],
            'amit.tiwari@luckyforge.local' => ['inventory_clerk'],
            'rajesh.deshmukh@luckyforge.local' => ['production_manager'],
        ];

        foreach ($userRoleMap as $email => $roleSlugs) {
            $user = User::where('email', $email)->first();
            if ($user) {
                $roleIds = Role::whereIn('slug', $roleSlugs)->pluck('id')->all();
                $user->roles()->sync($roleIds);
                $primarySlug = $roleSlugs[0];
                if (\App\Enums\Role::tryFrom($primarySlug)) {
                    $user->update(['role' => \App\Enums\Role::from($primarySlug)]);
                }
                $user->clearPermissionCache();
            }
        }
    }

    /**
     * Canonical role permissions grouped by business module.
     */
    public static function defaultPermissions(): array
    {
        return [
            // CRM & Pipeline
            ['module' => 'CRM', 'name' => 'View CRM Leads & Pipeline', 'slug' => 'crm.view', 'description' => 'View leads and deals pipeline.'],
            ['module' => 'CRM', 'name' => 'View All Corporate Leads', 'slug' => 'crm.lead.view_all', 'description' => 'Bypass territory scoping.'],
            ['module' => 'CRM', 'name' => 'Create New Lead', 'slug' => 'crm.lead.create', 'description' => 'Capture inquiries and leads.'],
            ['module' => 'CRM', 'name' => 'Edit Lead Details', 'slug' => 'crm.lead.edit', 'description' => 'Update valuation and contacts.'],
            ['module' => 'CRM', 'name' => 'Delete Lead', 'slug' => 'crm.lead.delete', 'description' => 'Remove leads from CRM.'],
            ['module' => 'CRM', 'name' => 'Reassign Deal Ownership', 'slug' => 'crm.lead.reassign', 'description' => 'Change assigned sales rep.'],
            ['module' => 'CRM', 'name' => 'Convert Lead to Order', 'slug' => 'crm.lead.convert', 'description' => 'Convert leads to sales orders.'],
            ['module' => 'CRM', 'name' => 'Log Commercial Activities', 'slug' => 'crm.activity.manage', 'description' => 'Log calls, demos, meetings.'],

            // Sales Orders
            ['module' => 'Sales', 'name' => 'View Sales Orders', 'slug' => 'sales.order.view', 'description' => 'View commercial orders.'],
            ['module' => 'Sales', 'name' => 'View Sales Orders (Legacy)', 'slug' => 'sales.view', 'description' => 'View commercial orders.'],
            ['module' => 'Sales', 'name' => 'Create Sales Order', 'slug' => 'sales.order.create', 'description' => 'Create new sales contracts.'],
            ['module' => 'Sales', 'name' => 'Edit Sales Order', 'slug' => 'sales.order.edit', 'description' => 'Modify prices and line items.'],
            ['module' => 'Sales', 'name' => 'Confirm Sales Order', 'slug' => 'sales.order.confirm', 'description' => 'Confirm and reserve warehouse stock.'],
            ['module' => 'Sales', 'name' => 'Cancel Sales Order', 'slug' => 'sales.order.cancel', 'description' => 'Cancel orders and release holds.'],

            // Fulfillment, Deliveries & Gate Pass
            ['module' => 'Logistics', 'name' => 'View Delivery Notes', 'slug' => 'deliveries.view', 'description' => 'View dispatches and packing slips.'],
            ['module' => 'Logistics', 'name' => 'Create Delivery Note', 'slug' => 'deliveries.create', 'description' => 'Prepare outward delivery note.'],
            ['module' => 'Logistics', 'name' => 'Dispatch Delivery Note', 'slug' => 'deliveries.dispatch', 'description' => 'Deduct physical warehouse inventory.'],
            ['module' => 'Logistics', 'name' => 'Verify Gate Pass Exit', 'slug' => 'deliveries.gate_pass.verify', 'description' => 'Authorize physical vehicle factory exit.'],
            ['module' => 'Logistics', 'name' => 'Request Document Reprint', 'slug' => 'deliveries.reprint.request', 'description' => 'Request duplicate delivery slip.'],
            ['module' => 'Logistics', 'name' => 'Approve Document Reprint', 'slug' => 'deliveries.reprint.approve', 'description' => 'Authorize duplicate reprints.'],

            // Billing, Invoicing & GST Compliance
            ['module' => 'Finance', 'name' => 'View Invoices', 'slug' => 'invoices.view', 'description' => 'View sales tax invoices.'],
            ['module' => 'Finance', 'name' => 'Generate Tax Invoice', 'slug' => 'invoices.create', 'description' => 'Issue commercial GST tax invoices.'],
            ['module' => 'Finance', 'name' => 'Generate E-Invoice & E-Way Bill', 'slug' => 'invoices.einvoice.generate', 'description' => 'Transmit INV-01 to IRP.'],
            ['module' => 'Finance', 'name' => 'Cancel E-Invoice (24h)', 'slug' => 'invoices.einvoice.cancel', 'description' => 'Cancel IRN on government portal.'],
            ['module' => 'Finance', 'name' => 'Record Invoice Payment', 'slug' => 'invoices.pay', 'description' => 'Settle balances in payment ledger.'],
            ['module' => 'Finance', 'name' => 'View Credit & Debit Notes', 'slug' => 'finance.credit_note.view', 'description' => 'View GST credit and debit notes register.'],
            ['module' => 'Finance', 'name' => 'Create Credit & Debit Notes', 'slug' => 'finance.credit_note.create', 'description' => 'Issue GST credit/debit adjustment notes against sales invoices.'],
            ['module' => 'Finance', 'name' => 'Approve Credit & Debit Notes', 'slug' => 'finance.credit_note.approve', 'description' => 'Authorize financial and inventory credit note adjustments.'],
            ['module' => 'Finance', 'name' => 'Generate CDN E-Invoice', 'slug' => 'finance.credit_note.einvoice', 'description' => 'Transmit CRN/DBN e-invoice payload to GST IRP portal.'],

            // Warranties & RMA Service
            ['module' => 'Service', 'name' => 'View Warranty Registry', 'slug' => 'warranties.view', 'description' => 'View active warranties and contracts.'],
            ['module' => 'Service', 'name' => 'Create Warranty Ticket (RMA)', 'slug' => 'warranties.claim.create', 'description' => 'Log customer RMA defect ticket.'],
            ['module' => 'Service', 'name' => 'Resolve Warranty Claim', 'slug' => 'warranties.claim.resolve', 'description' => 'Authorize repair or replacement.'],

            // Inventory & Warehouses
            ['module' => 'Inventory', 'name' => 'View Inventory & Stock Ledger', 'slug' => 'inventory.view', 'description' => 'View warehouses and quantities.'],
            ['module' => 'Inventory', 'name' => 'Perform Stock Adjustment', 'slug' => 'inventory.adjust', 'description' => 'Correct on-hand stock counts.'],
            ['module' => 'Inventory', 'name' => 'Internal Stock Transfer', 'slug' => 'inventory.transfer', 'description' => 'Move items between bins/warehouses.'],
            ['module' => 'Inventory', 'name' => 'Manage Warehouse Bins', 'slug' => 'inventory.locations.manage', 'description' => 'Create aisles, racks, and bins.'],
            ['module' => 'Inventory', 'name' => 'Scan Barcodes & Print Labels', 'slug' => 'inventory.barcode.manage', 'description' => 'Generate labels and scan.'],

            // Manufacturing & Production
            ['module' => 'Manufacturing & Production', 'name' => 'View Manufacturing Dashboard', 'slug' => 'manufacturing.view', 'description' => 'Access the manufacturing command center and production dashboard.'],
            ['module' => 'Manufacturing & Production', 'name' => 'View Bills of Materials', 'slug' => 'manufacturing.bom.view', 'description' => 'View bills of materials, raw material ratios, and assembly trees.'],
            ['module' => 'Manufacturing & Production', 'name' => 'Create Bills of Materials', 'slug' => 'manufacturing.bom.create', 'description' => 'Draft new engineering BOM specifications.'],
            ['module' => 'Manufacturing & Production', 'name' => 'Edit Bills of Materials', 'slug' => 'manufacturing.bom.edit', 'description' => 'Update component ratios, scrap factors, and routing notes.'],
            ['module' => 'Manufacturing & Production', 'name' => 'Delete Bills of Materials', 'slug' => 'manufacturing.bom.delete', 'description' => 'Delete draft or obsolete unapproved BOMs.'],
            ['module' => 'Manufacturing & Production', 'name' => 'Approve Bills of Materials', 'slug' => 'manufacturing.bom.approve', 'description' => 'Authorize, activate, and lock production-ready BOMs.'],
            ['module' => 'Manufacturing & Production', 'name' => 'View Work Orders', 'slug' => 'manufacturing.work_orders.view', 'description' => 'View work orders and shopfloor jobs.'],
            ['module' => 'Manufacturing & Production', 'name' => 'Create Work Orders', 'slug' => 'manufacturing.work_orders.create', 'description' => 'Release work orders from approved BOMs.'],
            ['module' => 'Manufacturing & Production', 'name' => 'Complete Work Orders', 'slug' => 'manufacturing.work_orders.complete', 'description' => 'Record finished goods output and scrap declaration.'],
            ['module' => 'Manufacturing & Production', 'name' => 'Execute Shopfloor Operations', 'slug' => 'manufacturing.kanban.execute', 'description' => 'Progress work in process operations.'],
            ['module' => 'Manufacturing & Production', 'name' => 'Manage Production Plans', 'slug' => 'manufacturing.manage_plans', 'description' => 'Manage material requirements and production plans.'],
            ['module' => 'Administration', 'name' => 'Personalize Sidebar', 'slug' => 'sidebar.customize.personal', 'description' => 'Reorder or hide navigation items for your own account.'],
            ['module' => 'Administration', 'name' => 'Manage Global Navigation & Icons', 'slug' => 'sidebar.manage.global', 'description' => 'Configure factory-wide navigation and shared SVG icons.'],

            // Purchasing & Procurement
            ['module' => 'Purchasing', 'name' => 'View Purchase Orders', 'slug' => 'purchasing.view', 'description' => 'View purchase orders and vendors.'],
            ['module' => 'Purchasing', 'name' => 'Create Material Requisition', 'slug' => 'purchasing.request.create', 'description' => 'Submit purchase requests.'],
            ['module' => 'Purchasing', 'name' => 'Approve & Issue Purchase Order', 'slug' => 'purchasing.order.manage', 'description' => 'Authorize vendor purchase orders.'],
            ['module' => 'Purchasing', 'name' => 'Process Goods Receipt (GRN)', 'slug' => 'purchasing.receipt.process', 'description' => 'Receive and inspect raw materials.'],

            // Projects & Tasks
            ['module' => 'Projects', 'name' => 'View Projects & Tasks', 'slug' => 'projects.view', 'description' => 'View project milestones and tasks.'],
            ['module' => 'Projects', 'name' => 'Manage Projects & Budgets', 'slug' => 'projects.manage', 'description' => 'Create projects and track budgets.'],
            ['module' => 'Projects', 'name' => 'Log Project Expenses', 'slug' => 'projects.expense.log', 'description' => 'Record direct project expenditures.'],

            // Master Data
            ['module' => 'Master Data', 'name' => 'Manage Products & Pricing', 'slug' => 'master_data.products.manage', 'description' => 'Create, edit, or delete products.'],
            ['module' => 'Master Data', 'name' => 'Manage Partners & Customers', 'slug' => 'master_data.partners.manage', 'description' => 'Manage customer/vendor directory.'],
            ['module' => 'Master Data', 'name' => 'Manage GST Tax Slabs', 'slug' => 'master_data.taxes.manage', 'description' => 'Manage standard statutory tax rates.'],

            // Workforce & HRMS
            ['module' => 'HRMS', 'name' => 'View HRMS & Directory', 'slug' => 'hrms.view', 'description' => 'View enterprise workforce directory and command center.'],
            ['module' => 'HRMS', 'name' => 'Access Personal Workspace', 'slug' => 'hrms.workspace', 'description' => 'Employee self-service check-in, stopwatch and delegated tasks.'],
            ['module' => 'HRMS', 'name' => 'Manage Employee Profiles', 'slug' => 'hrms.employees.manage', 'description' => 'Create and modify employee master records and statutory details.'],
            ['module' => 'HRMS', 'name' => 'Manage Attendance & Rosters', 'slug' => 'hrms.attendance.manage', 'description' => 'Monitor company check-ins and review timesheets.'],
            ['module' => 'HRMS', 'name' => 'Delegate & Manage Tasks', 'slug' => 'hrms.tasks.manage', 'description' => 'Assign, review, and manage workforce tasks.'],
            ['module' => 'HRMS', 'name' => 'Manage Departments & Structure', 'slug' => 'hrms.departments.manage', 'description' => 'Configure organizational units and job designations.'],
            ['module' => 'HRMS', 'name' => 'Apply for Leave & View Balances', 'slug' => 'hrms.leaves.apply', 'description' => 'Submit leave requests and view allocated leave balances.'],
            ['module' => 'HRMS', 'name' => 'Manage & Approve Leave Requests', 'slug' => 'hrms.leaves.manage', 'description' => 'Review, approve, or reject employee leave applications.'],
            ['module' => 'HRMS', 'name' => 'Manage Statutory Payroll', 'slug' => 'hrms.payroll.manage', 'description' => 'Generate monthly payroll, disburse salary slips, and download payslips.'],
            ['module' => 'HRMS', 'name' => 'Manage Individualized Salary Structures', 'slug' => 'hrms.salary_structure.manage', 'description' => 'Configure customized monthly CTC, basic, allowances, and statutory applicability per employee.'],
            ['module' => 'HRMS', 'name' => 'Manage Shifts & Geofences', 'slug' => 'hrms.shifts.manage', 'description' => 'Configure work shift hours, grace periods, and GPS office perimeters.'],
            ['module' => 'HRMS', 'name' => 'Manage Disciplinary Fines', 'slug' => 'hrms.fines.manage', 'description' => 'Issue, review, or waive disciplinary fines and payroll deductions.'],
            ['module' => 'HRMS', 'name' => 'Submit Confidential Grievance', 'slug' => 'hrms.grievances.submit', 'description' => 'Submit confidential workplace complaints and grievances.'],
            ['module' => 'HRMS', 'name' => 'Manage & Resolve Grievances', 'slug' => 'hrms.grievances.manage', 'description' => 'Investigate and resolve staff grievance tickets.'],

            // Field Service & Machine Maintenance
            ['module' => 'Services', 'name' => 'View Field Service Desk', 'slug' => 'services.view', 'description' => 'View breakdown job cards and maintenance tickets.'],
            ['module' => 'Services', 'name' => 'Manage Service Catalog', 'slug' => 'services.catalog.manage', 'description' => 'Configure diagnostic rates and AMC packages.'],
            ['module' => 'Services', 'name' => 'Create Breakdown Ticket', 'slug' => 'services.tickets.create', 'description' => 'Log new machine breakdowns and customer dispatches.'],
            ['module' => 'Services', 'name' => 'Dispatch Field Technician', 'slug' => 'services.tickets.dispatch', 'description' => 'Assign field engineers and scheduled visits.'],
            ['module' => 'Services', 'name' => 'Complete Repair & Job Card', 'slug' => 'services.tickets.complete', 'description' => 'Document root causes, spare parts, and test results.'],
            ['module' => 'Services', 'name' => 'Convert Job Card to Invoice', 'slug' => 'services.tickets.invoice', 'description' => 'Generate billable GST tax invoice from job card.'],

            // Employee Expense Management
            ['module' => 'Expenses', 'name' => 'View Expense Claims', 'slug' => 'expenses.view', 'description' => 'View staff expense claims and outlays.'],
            ['module' => 'Expenses', 'name' => 'Lodge Expense Claim', 'slug' => 'expenses.create', 'description' => 'Submit receipts, vouchers, and travel expenses.'],
            ['module' => 'Expenses', 'name' => 'Approve Expense Claim', 'slug' => 'expenses.approve', 'description' => 'Audit and approve employee expense claims.'],
            ['module' => 'Expenses', 'name' => 'Disburse Reimbursements', 'slug' => 'expenses.reimburse', 'description' => 'Record bank disbursement and payment references.'],
            ['module' => 'Expenses', 'name' => 'Manage Expense Categories', 'slug' => 'expenses.categories.manage', 'description' => 'Configure expense categories and policies.'],

            // System Administration
            ['module' => 'Administration', 'name' => 'Manage Staff Users & Accounts', 'slug' => 'admin.users.manage', 'description' => 'Create staff and reset passwords.'],
            ['module' => 'Administration', 'name' => 'Manage RBAC Roles & Matrix', 'slug' => 'admin.roles.manage', 'description' => 'Configure security matrix.'],
            ['module' => 'Administration', 'name' => 'Manage System Settings & CMS', 'slug' => 'admin.settings.manage', 'description' => 'Manage logos, errors, compliance.'],
            ['module' => 'Administration', 'name' => 'View Immutable Audit Trails', 'slug' => 'admin.audit.view', 'description' => 'Inspect security and change logs.'],
        ];
    }

    /**
     * Standard 10 Roles and their default permission matrix.
     */
    public static function defaultRoles(): array
    {
        $allPermSlugs = array_column(self::defaultPermissions(), 'slug');

        return [
            'admin' => [
                'name' => 'System Administrator',
                'slug' => 'admin',
                'description' => 'Universal enterprise superuser with unrestricted access across all systems',
                'badge_color' => 'purple',
                'is_system' => true,
                'permissions' => $allPermSlugs,
            ],
            'production_manager' => [
                'name' => 'Production Manager',
                'slug' => 'production_manager',
                'description' => 'Oversees bills of materials, MRP production planning, and shop-floor execution',
                'badge_color' => 'indigo',
                'is_system' => false,
                'permissions' => [
                    'manufacturing.view',
                    'manufacturing.bom.view',
                    'manufacturing.bom.create',
                    'manufacturing.bom.edit',
                    'manufacturing.bom.approve',
                    'manufacturing.work_orders.view',
                    'manufacturing.work_orders.create',
                    'manufacturing.work_orders.complete',
                    'manufacturing.kanban.execute',
                    'manufacturing.manage_plans',
                    'inventory.view',
                    'inventory.transfer',
                    'purchasing.request.create',
                    'hrms.workspace',
                    'hrms.leaves.apply',
                    'expenses.view',
                    'expenses.create',
                ],
            ],
            'inventory_clerk' => [
                'name' => 'Inventory & Logistics Specialist',
                'slug' => 'inventory_clerk',
                'description' => 'Manages warehouse bin coordinates, stock adjustments, and material relocations',
                'badge_color' => 'emerald',
                'is_system' => false,
                'permissions' => [
                    'inventory.view',
                    'manufacturing.view',
                    'manufacturing.bom.view',
                    'inventory.adjust',
                    'inventory.transfer',
                    'inventory.barcode.manage',
                    'deliveries.view',
                    'deliveries.dispatch',
                    'deliveries.gate_pass.verify',
                    'purchasing.receipt.process',
                    'hrms.workspace',
                    'hrms.leaves.apply',
                    'expenses.view',
                    'expenses.create',
                ],
            ],
            'warehouse_manager' => [
                'name' => 'Warehouse & Logistics Manager',
                'slug' => 'warehouse_manager',
                'description' => 'Supervises warehouse bays, logistics operations, and physical outward gate verification',
                'badge_color' => 'emerald',
                'is_system' => false,
                'permissions' => [
                    'inventory.view',
                    'inventory.adjust',
                    'inventory.transfer',
                    'inventory.locations.manage',
                    'inventory.barcode.manage',
                    'deliveries.view',
                    'deliveries.create',
                    'deliveries.dispatch',
                    'deliveries.gate_pass.verify',
                    'deliveries.reprint.request',
                    'deliveries.reprint.approve',
                    'purchasing.receipt.process',
                    'hrms.workspace',
                    'hrms.leaves.apply',
                    'hrms.leaves.manage',
                    'expenses.view',
                    'expenses.create',
                ],
            ],
            'security_guard' => [
                'name' => 'Security Guard / Gatekeeper',
                'slug' => 'security_guard',
                'description' => 'Authorizes physical factory exit, vehicle inspection, and outward gate passes',
                'badge_color' => 'slate',
                'is_system' => false,
                'permissions' => [
                    'deliveries.gate_pass.verify',
                    'inventory.view',
                    'hrms.workspace',
                    'hrms.leaves.apply',
                ],
            ],
            'sales_rep' => [
                'name' => 'Sales & Commercial Lead',
                'slug' => 'sales_rep',
                'description' => 'Drives client sales orders, delivery dispatching, and customer warranty tickets',
                'badge_color' => 'blue',
                'is_system' => false,
                'permissions' => [
                    'crm.view',
                    'crm.lead.create',
                    'crm.lead.edit',
                    'crm.lead.convert',
                    'crm.activity.manage',
                    'sales.order.view',
                    'sales.order.create',
                    'sales.order.edit',
                    'sales.order.confirm',
                    'deliveries.view',
                    'deliveries.create',
                    'deliveries.dispatch',
                    'deliveries.reprint.request',
                    'invoices.view',
                    'invoices.create',
                    'invoices.einvoice.generate',
                    'invoices.einvoice.cancel',
                    'invoices.pay',
                    'finance.credit_note.view',
                    'finance.credit_note.create',
                    'warranties.view',
                    'warranties.claim.create',
                    'inventory.view',
                    'hrms.workspace',
                    'hrms.leaves.apply',
                    'expenses.view',
                    'expenses.create',
                ],
            ],
            'sales_manager' => [
                'name' => 'Sales & Commercial Manager',
                'slug' => 'sales_manager',
                'description' => 'Directs sales operations, corporate CRM pipeline deals, and delivery document reprints',
                'badge_color' => 'indigo',
                'is_system' => false,
                'permissions' => [
                    'crm.view',
                    'crm.lead.view_all',
                    'crm.lead.create',
                    'crm.lead.edit',
                    'crm.lead.delete',
                    'crm.lead.reassign',
                    'crm.lead.convert',
                    'crm.activity.manage',
                    'sales.order.view',
                    'sales.order.create',
                    'sales.order.edit',
                    'sales.order.confirm',
                    'sales.order.cancel',
                    'deliveries.view',
                    'deliveries.create',
                    'deliveries.dispatch',
                    'deliveries.gate_pass.verify',
                    'deliveries.reprint.request',
                    'deliveries.reprint.approve',
                    'invoices.view',
                    'invoices.create',
                    'invoices.einvoice.generate',
                    'invoices.einvoice.cancel',
                    'invoices.pay',
                    'finance.credit_note.view',
                    'finance.credit_note.create',
                    'finance.credit_note.approve',
                    'finance.credit_note.einvoice',
                    'warranties.view',
                    'warranties.claim.create',
                    'inventory.view',
                    'hrms.workspace',
                    'hrms.leaves.apply',
                    'hrms.leaves.manage',
                    'expenses.view',
                    'expenses.create',
                    'expenses.approve',
                    'expenses.reimburse',
                    'expenses.categories.manage',
                ],
            ],
            'purchasing_officer' => [
                'name' => 'Purchasing & Procurement Officer',
                'slug' => 'purchasing_officer',
                'description' => 'Manages vendor relations, material purchase orders, and supplier receipts',
                'badge_color' => 'amber',
                'is_system' => false,
                'permissions' => [
                    'purchasing.view',
                    'purchasing.request.create',
                    'purchasing.order.manage',
                    'purchasing.receipt.process',
                    'master_data.partners.manage',
                    'inventory.view',
                    'hrms.workspace',
                    'hrms.leaves.apply',
                    'expenses.view',
                    'expenses.create',
                ],
            ],
            'project_manager' => [
                'name' => 'Project Manager',
                'slug' => 'project_manager',
                'description' => 'Supervises projects, tasks, milestones, and deliverable execution schedules',
                'badge_color' => 'indigo',
                'is_system' => false,
                'permissions' => [
                    'projects.view',
                    'projects.manage',
                    'projects.expense.log',
                    'manufacturing.view',
                    'manufacturing.bom.view',
                    'inventory.view',
                    'hrms.workspace',
                    'hrms.leaves.apply',
                ],
            ],
            'quality_inspector' => [
                'name' => 'Quality & RMA Auditor',
                'slug' => 'quality_inspector',
                'description' => 'Audits finished goods, tests warranty claims, and manages service repairs',
                'badge_color' => 'rose',
                'is_system' => false,
                'permissions' => [
                    'warranties.view',
                    'warranties.claim.create',
                    'warranties.claim.resolve',
                    'manufacturing.view',
                    'manufacturing.bom.view',
                    'manufacturing.bom.approve',
                    'manufacturing.kanban.execute',
                    'inventory.view',
                    'hrms.workspace',
                    'hrms.leaves.apply',
                    'expenses.view',
                    'expenses.create',
                ],
            ],
            'hr_manager' => [
                'name' => 'HR Manager',
                'slug' => 'hr_manager',
                'description' => 'Oversees employee lifecycles, attendance, payroll calculations, leave requests, and workforce operations',
                'badge_color' => 'indigo',
                'is_system' => false,
                'permissions' => [
                    'hrms.view',
                    'hrms.workspace',
                    'hrms.employees.manage',
                    'hrms.attendance.manage',
                    'hrms.tasks.manage',
                    'hrms.departments.manage',
                    'hrms.leaves.apply',
                    'hrms.leaves.manage',
                    'hrms.payroll.manage',
                    'hrms.salary_structure.manage',
                    'hrms.shifts.manage',
                    'hrms.fines.manage',
                    'hrms.grievances.submit',
                    'hrms.grievances.manage',
                    'expenses.view',
                    'expenses.create',
                    'expenses.approve',
                    'expenses.reimburse',
                    'expenses.categories.manage',
                ],
            ],
        ];
    }
}
