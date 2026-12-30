<?php

use App\Http\Controllers\Admin\EInvoiceSettingController;
use App\Http\Controllers\Admin\SidebarStudioController;
use App\Http\Controllers\Admin\CustomIconController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Auth\DemoLeadController;
use App\Http\Controllers\BarcodeController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\CompanySettingController;
use App\Http\Controllers\CreditNoteController;
use App\Http\Controllers\CrmCalendarController;
use App\Http\Controllers\CrmController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\GatePassController;
use App\Http\Controllers\InternalTransferController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\ManufacturingController;
use App\Http\Controllers\ManufacturingKanbanController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\ProductionPlanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\PurchasingController;
use App\Http\Controllers\ReorderRuleController;
use App\Http\Controllers\RolePermissionController;
use App\Http\Controllers\SalesController;
use App\Http\Controllers\SystemGuideController;
use App\Http\Controllers\UserRoleController;
use App\Http\Controllers\UserSidebarPreferenceController;
use App\Http\Controllers\WarehouseLocationController;
use App\Http\Controllers\WarrantyController;
use App\Http\Controllers\Services\ServiceMasterController;
use App\Http\Controllers\Services\ServiceTicketController;
use App\Http\Controllers\Finance\ExpenseClaimController;
use Illuminate\Support\Facades\Route;

// =========================================================================
// 1. PUBLIC AUTHENTICATION ROUTES
// =========================================================================
Route::middleware('throttle:5,1')->group(function () {
    Route::get('/demo/register', [DemoLeadController::class, 'create'])->name('demo.register');
    Route::post('/demo/register', [DemoLeadController::class, 'store'])->name('demo.store');
});
Route::get('/demo/verify', [DemoLeadController::class, 'showVerify'])
    ->middleware('throttle:20,1')
    ->name('demo.verify');
Route::post('/demo/verify', [DemoLeadController::class, 'verify'])
    ->middleware('throttle:10,1')
    ->name('demo.verify.store');
Route::post('/demo/resend', [DemoLeadController::class, 'resend'])
    ->middleware('throttle:3,1')
    ->name('demo.resend');
Route::post('/debug-live-mail', [DemoLeadController::class, 'debugLiveMail'])
    ->middleware(['auth', 'role:admin', 'throttle:2,1'])
    ->name('mail.debug-live');

Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.submit');
Route::get('/demo', [\App\Http\Controllers\PreviewController::class, 'landing'])->name('preview.landing');
Route::prefix('preview')->name('preview.')->controller(\App\Http\Controllers\PreviewController::class)->group(function () {
    Route::post('enter', 'enter')->middleware('throttle:20,1,preview-enter:')->name('enter');
    Route::post('switch', 'switchRole')->middleware('throttle:30,1,preview-switch:')->name('switch');
    Route::post('exit', 'exitDemo')->name('exit');
    Route::get('workspace/{module?}', 'show')->name('show');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// =========================================================================
// 2. AUTHENTICATED OPERATIONAL DOMAIN MODULES
// =========================================================================
Route::middleware('auth')->group(function () {

    Route::post('/sidebar/preferences', [UserSidebarPreferenceController::class, 'update'])
        ->middleware('can:sidebar.customize.personal')
        ->name('sidebar.preferences.update');

    Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');
    Route::get('/calendar/events', [CalendarController::class, 'events'])->name('calendar.events');
    // Printable PDF Document Generation (RBAC-Guarded)
    Route::prefix('documents')->name('documents.')->group(function () {
        Route::get('/invoices/{id}/pdf', [DocumentController::class, 'invoice'])
            ->middleware('role:admin,sales_rep')
            ->name('invoice.pdf');

        Route::get('/deliveries/{id}/pdf', [DocumentController::class, 'deliveryNote'])
            ->middleware('role:admin,sales_rep')
            ->name('delivery.pdf');

        Route::get('/deliveries/{id}/eway-bill/pdf', [DocumentController::class, 'ewayBillPdf'])
            ->middleware('role:admin,sales_rep')
            ->name('delivery.eway-bill.pdf');

        Route::get('/deliveries/{id}/gate-pass/pdf', [DocumentController::class, 'gatePassPdf'])
            ->name('delivery.gate-pass.pdf');

        Route::get('/purchase-orders/{id}/pdf', [DocumentController::class, 'purchaseOrder'])
            ->middleware('role:admin,purchasing_officer')
            ->name('purchase-order.pdf');

        Route::get('/credit-notes/{id}/pdf', [DocumentController::class, 'creditNote'])
            ->middleware('role:admin,sales_rep,sales_manager')
            ->name('credit-note.pdf');
    });
    // Executive Dashboard (Accessible to all authenticated users)
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Manufacturing pages require dashboard access; each operation has its own capability check.
    Route::prefix('manufacturing')->name('manufacturing.')->middleware('can:manufacturing.view')->group(function () {
        Route::get('/boms', [ManufacturingController::class, 'bomsIndex'])->name('boms.index');
        Route::get('/boms/create', [ManufacturingController::class, 'bomsCreate'])->name('boms.create');
        Route::post('/boms', [ManufacturingController::class, 'bomsStore'])->name('boms.store');
        Route::get('/boms/{id}/edit', [ManufacturingController::class, 'bomsEdit'])->name('boms.edit');
        Route::put('/boms/{id}', [ManufacturingController::class, 'bomsUpdate'])->name('boms.update');
        Route::delete('/boms/{id}', [ManufacturingController::class, 'bomsDestroy'])->name('boms.destroy');
        Route::get('/boms/{id}', [ManufacturingController::class, 'bomsShow'])->name('boms.show');
        Route::post('/boms/{id}/approve', [ManufacturingController::class, 'bomsApprove'])->name('boms.approve');

        Route::get('/orders', [ManufacturingController::class, 'ordersIndex'])->name('orders.index');
        Route::get('/orders/create', [ManufacturingController::class, 'ordersCreate'])->name('orders.create');
        Route::post('/orders', [ManufacturingController::class, 'ordersStore'])->name('orders.store');
        Route::get('/orders/{id}', [ManufacturingController::class, 'ordersShow'])->name('orders.show');
        Route::post('/orders/{id}/issue-materials', [ManufacturingController::class, 'ordersIssueMaterials'])->name('orders.issue');
        Route::post('/orders/{id}/operations/{operationId}', [ManufacturingController::class, 'ordersAdvanceOperation'])->name('orders.advance-op');
        Route::post('/orders/{id}/record-output', [ManufacturingController::class, 'ordersRecordOutput'])->name('orders.record-output');

        // Production Planning (MRP / MPS)
        Route::get('/plans', [ProductionPlanController::class, 'index'])->name('plans.index');
        Route::get('/plans/create', [ProductionPlanController::class, 'create'])->name('plans.create');
        Route::post('/plans', [ProductionPlanController::class, 'store'])->name('plans.store');
        Route::get('/plans/{id}', [ProductionPlanController::class, 'show'])->name('plans.show');
        Route::post('/plans/{id}/generate-requests', [ProductionPlanController::class, 'generateRequests'])->name('plans.generate-requests');
        Route::post('/plans/{id}/release-orders', [ProductionPlanController::class, 'releaseOrders'])->name('plans.release-orders');

        Route::post('/orders/{id}/operations', [ManufacturingController::class, 'addOperation'])->name('orders.operations.store');
        Route::delete('/orders/{id}/operations/{operationId}', [ManufacturingController::class, 'removeOperation'])->name('orders.operations.destroy');
        // Kanban Endpoints
        Route::get('/kanban', [ManufacturingKanbanController::class, 'index'])->name('kanban.index');
        Route::patch('/kanban/operations/{id}', [ManufacturingKanbanController::class, 'updateStatus'])->name('kanban.update-status');
    });

    // Purchasing Domain (Admin, Purchasing Officer)
    Route::prefix('purchasing')->name('purchasing.')->middleware('role:admin,purchasing_officer')->group(function () {
        Route::get('/requests', [PurchasingController::class, 'requestsIndex'])->name('requests.index');
        Route::get('/requests/{id}', [PurchasingController::class, 'requestsShow'])->name('requests.show');

        Route::get('/orders', [PurchasingController::class, 'ordersIndex'])->name('orders.index');
        Route::get('/orders/create', [PurchasingController::class, 'ordersCreate'])->name('orders.create');
        Route::post('/orders', [PurchasingController::class, 'ordersStore'])->name('orders.store');
        Route::get('/orders/{id}', [PurchasingController::class, 'ordersShow'])->name('orders.show');
        Route::post('/orders/{id}/approve', [PurchasingController::class, 'ordersApprove'])->name('orders.approve');

        Route::get('/orders/{id}/receipts/create', [PurchasingController::class, 'receiptsCreate'])->name('receipts.create');
        Route::post('/orders/{id}/receipts', [PurchasingController::class, 'receiptsStore'])->name('receipts.store');
        Route::get('/receipts/{id}', [PurchasingController::class, 'receiptsShow'])->name('receipts.show');
    });

    // CRM & Sales Pipeline (Admin, Sales Representative, Sales Manager)
    Route::prefix('crm')->name('crm.')->middleware('role:admin,sales_rep,sales_manager')->group(function () {
        Route::get('/dashboard', [CrmController::class, 'dashboard'])->name('dashboard');
        Route::get('/pipeline', [CrmController::class, 'pipeline'])->name('pipeline');
        Route::get('/pipeline/column', [CrmController::class, 'pipelineColumn'])->name('pipeline.column');
        Route::patch('/leads/{id}/stage', [CrmController::class, 'updateStage'])->name('leads.update-stage');
        Route::post('/leads/{id}/reassign', [CrmController::class, 'reassign'])->name('leads.reassign');
        Route::post('/leads/{id}/convert', [CrmController::class, 'convert'])->name('leads.convert');
        Route::post('/leads/{id}/activities', [CrmController::class, 'logActivity'])->name('leads.activities.store');

        // Sales & CRM Velocity Calendar
        Route::get('/calendar', [CrmCalendarController::class, 'index'])->name('calendar.index');
        Route::get('/calendar/events', [CrmCalendarController::class, 'events'])->name('calendar.events');
        Route::patch('/calendar/reschedule/{id}', [CrmCalendarController::class, 'reschedule'])->name('calendar.reschedule');
        Route::post('/calendar/complete/{id}', [CrmCalendarController::class, 'completeActivity'])->name('calendar.complete');

        Route::get('/leads', [CrmController::class, 'index'])->name('leads.index');
        Route::get('/leads/create', [CrmController::class, 'create'])->name('leads.create');
        Route::post('/leads', [CrmController::class, 'store'])->name('leads.store');
        Route::get('/leads/{id}', [CrmController::class, 'show'])->name('leads.show');
        Route::get('/leads/{id}/edit', [CrmController::class, 'edit'])->name('leads.edit');
        Route::put('/leads/{id}', [CrmController::class, 'update'])->name('leads.update');
        Route::delete('/leads/{id}', [CrmController::class, 'destroy'])->name('leads.destroy');
    });

    // Sales Domain (Admin, Sales Representative, Sales Manager)
    Route::prefix('sales')->name('sales.')->middleware('role:admin,sales_rep,sales_manager')->group(function () {
        Route::get('/orders', [SalesController::class, 'ordersIndex'])->name('orders.index');
        Route::get('/orders/create', [SalesController::class, 'ordersCreate'])->name('orders.create');
        Route::post('/orders', [SalesController::class, 'ordersStore'])->name('orders.store');
        Route::get('/orders/{id}', [SalesController::class, 'ordersShow'])->name('orders.show');
        Route::post('/orders/{id}/confirm', [SalesController::class, 'ordersConfirm'])->name('orders.confirm');
        Route::post('/orders/{id}/items', [SalesController::class, 'addItems'])->name('orders.items.store');

        Route::get('/deliveries', [SalesController::class, 'deliveriesIndex'])->name('deliveries.index');
        Route::get('/orders/{id}/deliveries/create', [SalesController::class, 'deliveriesCreate'])->name('orders.deliveries.create');
        Route::post('/orders/{id}/deliveries', [SalesController::class, 'deliveriesStore'])->name('orders.deliveries.store');
        Route::get('/deliveries/{id}/pick-list', [SalesController::class, 'pickList'])->name('deliveries.pick-list');
        Route::post('/deliveries/{id}/reprint-request', [SalesController::class, 'reprintRequest'])->name('deliveries.reprint-request');

        Route::post('/orders/{id}/invoices', [SalesController::class, 'invoicesCreate'])->name('orders.invoices.create');
        Route::get('/invoices/{id}', [SalesController::class, 'invoicesShow'])->name('invoices.show');
        Route::post('/invoices/{id}/pay', [SalesController::class, 'invoicesPay'])->name('invoices.pay');
        Route::post('/invoices/{id}/einvoice', [SalesController::class, 'generateEInvoice'])->name('invoices.einvoice');
        Route::post('/invoices/{id}/cancel-einvoice', [SalesController::class, 'cancelEInvoice'])->name('invoices.cancel-einvoice');
        Route::post('/invoices/{id}/reprint-request', [SalesController::class, 'invoiceReprintRequest'])->name('invoices.reprint-request');

        // Document Reprint Governance Queue & Approval Workflow
        Route::get('/reprint-requests', [SalesController::class, 'reprintsIndex'])->name('reprint-requests.index');
        Route::get('/reprints', fn () => redirect()->route('sales.reprint-requests.index'));
        Route::post('/reprint-requests/{id}/approve', [SalesController::class, 'approveReprint'])->name('reprint-requests.approve');
        Route::post('/reprint-requests/{id}/reject', [SalesController::class, 'rejectReprint'])->name('reprint-requests.reject');

        // Customer Warranties & Service Management
        Route::prefix('warranties')->name('warranties.')->group(function () {
            Route::get('/', [WarrantyController::class, 'index'])->name('index');
            Route::get('/{id}', [WarrantyController::class, 'show'])->name('show');
            Route::post('/{id}', [WarrantyController::class, 'handlePostFallback'])->name('post.fallback');
            Route::post('/{id}/claims', [WarrantyController::class, 'storeClaim'])->name('claims.store');
            Route::match(['post', 'put'], '/claims/{claimId}', [WarrantyController::class, 'updateClaim'])->name('claims.update');
            Route::post('/claims/{claimId}/generate-invoice', [WarrantyController::class, 'generateInvoice'])->name('claims.generate-invoice');
        });
    });

    // Finance & Statutory Accounting (Admin, Sales Manager, Sales Rep)
    Route::get('/credit-notes/invoices/{id}/details', [CreditNoteController::class, 'getInvoiceDetails'])
        ->middleware('role:admin,sales_rep,sales_manager')
        ->name('credit-notes.invoice-details');

    Route::prefix('finance')->name('finance.')->middleware('role:admin,sales_rep,sales_manager')->group(function () {
        Route::get('/credit-notes', [CreditNoteController::class, 'index'])->name('credit-notes.index');
        Route::get('/credit-notes/create', [CreditNoteController::class, 'create'])->name('credit-notes.create');
        Route::get('/credit-notes/invoices/{id}/details', [CreditNoteController::class, 'getInvoiceDetails'])->name('credit-notes.invoice-details');
        Route::get('/invoices/{id}/details', [CreditNoteController::class, 'getInvoiceDetails'])->name('invoices.details');
        Route::post('/credit-notes', [CreditNoteController::class, 'store'])->name('credit-notes.store');
        Route::get('/credit-notes/{id}', [CreditNoteController::class, 'show'])->name('credit-notes.show');
        Route::post('/credit-notes/{id}/approve', [CreditNoteController::class, 'approve'])->name('credit-notes.approve');
        Route::post('/credit-notes/{id}/cancel', [CreditNoteController::class, 'cancel'])->name('credit-notes.cancel');
        Route::post('/credit-notes/{id}/einvoice', [CreditNoteController::class, 'generateEInvoice'])->name('credit-notes.einvoice');
        Route::get('/invoices/{id}', [SalesController::class, 'invoicesShow'])->name('invoices.show');
        Route::get('/', fn() => redirect()->route('finance.expenses.index'))->name('index');
    });

    // Employee Expense Management (Claims & Reimbursements Desk)
    Route::prefix('finance/expenses')->name('finance.expenses.')->group(function () {
        Route::get('/', [ExpenseClaimController::class, 'index'])->middleware('can:expenses.view')->name('index');
        Route::get('/create', [ExpenseClaimController::class, 'create'])->middleware('can:expenses.create')->name('create');
        Route::post('/', [ExpenseClaimController::class, 'store'])->middleware('can:expenses.create')->name('store');
        Route::get('/export-payout-batch', [ExpenseClaimController::class, 'exportPayoutBatch'])->middleware('can:expenses.reimburse')->name('payout-batch');
        Route::post('/categories', [ExpenseClaimController::class, 'storeCategory'])->middleware('can:expenses.categories.access')->name('categories.store');
        Route::put('/categories/{id}', [ExpenseClaimController::class, 'updateCategory'])->middleware('can:expenses.categories.access')->name('categories.update');
        Route::patch('/categories/{id}/toggle', [ExpenseClaimController::class, 'toggleCategory'])->middleware('can:expenses.categories.access')->name('categories.toggle');
        Route::delete('/categories/{id}', [ExpenseClaimController::class, 'destroyCategory'])->middleware('can:expenses.categories.access')->name('categories.destroy');
        Route::get('/{claim}', [ExpenseClaimController::class, 'show'])->middleware('can:expenses.view')->name('show');
        Route::get('/{claim}/edit', [ExpenseClaimController::class, 'edit'])->middleware('can:expenses.create')->name('edit');
        Route::put('/{claim}', [ExpenseClaimController::class, 'update'])->middleware('can:expenses.create')->name('update');
        Route::delete('/{claim}', [ExpenseClaimController::class, 'destroy'])->middleware('can:expenses.create')->name('destroy');
        Route::post('/{claim}/approve', [ExpenseClaimController::class, 'approve'])->middleware('can:expenses.approve')->name('approve');
        Route::post('/{claim}/reject', [ExpenseClaimController::class, 'reject'])->middleware('can:expenses.approve')->name('reject');
        Route::post('/{claim}/disburse', [ExpenseClaimController::class, 'disburse'])->middleware('can:expenses.reimburse')->name('disburse');
        Route::post('/{claim}/reimburse', [ExpenseClaimController::class, 'reimburse'])->middleware('can:expenses.reimburse')->name('reimburse');
    });

    // Field Service & Machine Maintenance Domain
    Route::prefix('services')->name('services.')->group(function () {
        // Customer Installed Equipment & AMC Master
        Route::get('/equipment', [\App\Http\Controllers\Services\CustomerEquipmentController::class, 'index'])->middleware('can:services.view')->name('equipment.index');
        Route::post('/equipment', [\App\Http\Controllers\Services\CustomerEquipmentController::class, 'store'])->middleware('can:services.view')->name('equipment.store');
        Route::put('/equipment/{id}', [\App\Http\Controllers\Services\CustomerEquipmentController::class, 'update'])->middleware('can:services.view')->name('equipment.update');
        Route::delete('/equipment/{id}', [\App\Http\Controllers\Services\CustomerEquipmentController::class, 'destroy'])->middleware('can:services.view')->name('equipment.destroy');
        Route::get('/equipment/customer/{customerId}', [\App\Http\Controllers\Services\CustomerEquipmentController::class, 'byCustomer'])->middleware('can:services.view')->name('equipment.by-customer');

        // Service Master Catalog
        Route::get('/catalog', [ServiceMasterController::class, 'index'])->middleware('can:services.catalog.access')->name('catalog.index');
        Route::post('/catalog', [ServiceMasterController::class, 'store'])->middleware('can:services.catalog.manage')->name('catalog.store');
        Route::put('/catalog/{serviceItem}', [ServiceMasterController::class, 'update'])->middleware('can:services.catalog.manage')->name('catalog.update');
        Route::match(['post', 'patch'], '/catalog/{serviceItem}/toggle', [ServiceMasterController::class, 'toggle'])->middleware('can:services.catalog.manage')->name('catalog.toggle');
        Route::delete('/catalog/{serviceItem}', [ServiceMasterController::class, 'destroy'])->middleware('can:services.catalog.manage')->name('catalog.destroy');

        // Service Tickets & Machine Breakdown Work Orders
        Route::get('/tickets', [ServiceTicketController::class, 'index'])->middleware('can:services.view')->name('tickets.index');
        Route::get('/tickets/create', [ServiceTicketController::class, 'create'])->middleware('can:services.tickets.create')->name('tickets.create');
        Route::post('/tickets', [ServiceTicketController::class, 'store'])->middleware('can:services.tickets.create')->name('tickets.store');
        Route::get('/tickets/{id}/pdf', [ServiceTicketController::class, 'pdf'])->middleware('can:services.view')->name('tickets.pdf');
        Route::get('/tickets/{ticket}', [ServiceTicketController::class, 'show'])->middleware('can:services.view')->name('tickets.show');
        Route::get('/tickets/{ticket}/edit', [ServiceTicketController::class, 'edit'])->middleware('can:services.tickets.edit')->name('tickets.edit');
        Route::put('/tickets/{ticket}', [ServiceTicketController::class, 'update'])->middleware('can:services.tickets.edit')->name('tickets.update');
        Route::post('/tickets/{ticket}/sign', [ServiceTicketController::class, 'sign'])->middleware('can:services.tickets.complete')->name('tickets.sign');
        Route::post('/tickets/{ticket}/step', [ServiceTicketController::class, 'step'])->middleware('can:services.tickets.complete')->name('tickets.step');
        Route::post('/tickets/{ticket}/dispatch', [ServiceTicketController::class, 'dispatchTechnician'])->middleware('can:services.tickets.dispatch')->name('tickets.dispatch');
        Route::post('/tickets/{ticket}/start-work', [ServiceTicketController::class, 'startWork'])->middleware('can:services.tickets.complete')->name('tickets.start-work');
        Route::post('/tickets/{ticket}/items', [ServiceTicketController::class, 'addItem'])->middleware('can:services.tickets.complete')->name('tickets.add-item');
        Route::delete('/tickets/{ticket}/items/{item}', [ServiceTicketController::class, 'removeItem'])->middleware('can:services.tickets.complete')->name('tickets.remove-item');
        Route::post('/tickets/{ticket}/complete', [ServiceTicketController::class, 'complete'])->middleware('can:services.tickets.complete')->name('tickets.complete');
        Route::post('/tickets/{ticket}/convert-invoice', [ServiceTicketController::class, 'convertToInvoice'])->middleware('can:services.tickets.invoice')->name('tickets.convert-invoice');
    });

    // Outward Deliveries & Gate Pass Operations (Accessible to Sales, Warehouse, Logistics & Security Gatekeepers)
    Route::prefix('sales')->name('sales.')->middleware('role:admin,sales_rep,sales_manager,warehouse_manager,security_guard,inventory_clerk')->group(function () {
        Route::get('/deliveries/{id}', [SalesController::class, 'deliveriesShow'])->name('deliveries.show');
        Route::post('/deliveries/{id}/gate-pass', [SalesController::class, 'verifyGatePass'])->name('deliveries.gate-pass.verify');
    });

    // Dedicated Security Guard Desk & Logistics Gate Pass (Security Guards, Warehouse Managers, Admins)
    Route::prefix('logistics')->name('logistics.')->middleware('role:admin,security_guard,warehouse_manager,inventory_clerk,sales_manager')->group(function () {
        Route::get('/gate-pass', [GatePassController::class, 'index'])->name('gate-pass.index');
        Route::post('/gate-pass/{id}/verify', [GatePassController::class, 'verify'])->name('gate-pass.verify');
    });

    // Project Management Domain (Admin, Project Manager)
    Route::prefix('projects')->name('projects.')->middleware('role:admin,project_manager')->group(function () {
        Route::get('/', [ProjectController::class, 'index'])->name('index');
        Route::get('/create', [ProjectController::class, 'create'])->name('create');
        Route::post('/', [ProjectController::class, 'store'])->name('store');
        Route::get('/{id}', [ProjectController::class, 'show'])->name('show');

        Route::post('/{id}/milestones', [ProjectController::class, 'storeMilestone'])->name('milestones.store');
        Route::post('/{id}/milestones/{milestoneId}/reach', [ProjectController::class, 'reachMilestone'])->name('milestones.reach');

        Route::post('/{id}/tasks', [ProjectController::class, 'storeTask'])->name('tasks.store');
        Route::post('/{id}/tasks/{taskId}/status', [ProjectController::class, 'updateTaskStatus'])->name('tasks.status');

        Route::post('/{id}/expenses', [ProjectController::class, 'storeExpense'])->name('expenses.store');
    });

    // Inventory Domain (Admin, Inventory Clerk, Production Manager)
    Route::prefix('inventory')->name('inventory.')->middleware('role:admin,inventory_clerk,production_manager')->group(function () {
        Route::get('/warehouses', [InventoryController::class, 'warehousesIndex'])->name('warehouses.index');
        Route::get('/warehouses/{id}', [InventoryController::class, 'warehousesShow'])->name('warehouses.show');
        Route::get('/ledger', [InventoryController::class, 'ledgerIndex'])->name('ledger.index');
        Route::get('/transfers', [InternalTransferController::class, 'index'])->name('transfers.index');
        Route::post('/transfers', [InternalTransferController::class, 'store'])->name('transfers.store');
        Route::get('/adjustments/create', [InventoryController::class, 'adjustmentsCreate'])->name('adjustments.create');
        Route::post('/adjustments', [InventoryController::class, 'adjustmentsStore'])->name('adjustments.store');
        Route::get('/reorder-rules', [ReorderRuleController::class, 'index'])->name('reorder-rules.index');
        Route::post('/reorder-rules', [ReorderRuleController::class, 'storeOrUpdate'])->name('reorder-rules.save');
        Route::delete('/reorder-rules/{id}', [ReorderRuleController::class, 'destroy'])->name('reorder-rules.destroy');
        Route::prefix('warehouses/{warehouseId}/locations')->name('warehouses.locations.')->group(function () {
            Route::get('/', [WarehouseLocationController::class, 'index'])->name('index');
            Route::post('/', [WarehouseLocationController::class, 'store'])->name('store');
            Route::post('/bulk', [WarehouseLocationController::class, 'bulkGenerate'])->name('bulk');
            Route::put('/{locationId}', [WarehouseLocationController::class, 'update'])->name('update');
            Route::delete('/{locationId}', [WarehouseLocationController::class, 'destroy'])->name('destroy');
        });
        // Barcode & QR Label Generation & Mobile Scanning
        Route::prefix('barcode')->name('barcode.')->group(function () {
            Route::get('/scan', [BarcodeController::class, 'scanner'])->name('scanner');
            Route::get('/lookup', [BarcodeController::class, 'lookup'])->name('lookup');
            Route::get('/print/{id}', [BarcodeController::class, 'printProductLabel'])->name('print-product');
        });
    });

    // Master Data Domain (Admin Only)
    Route::prefix('master-data')->name('master-data.')->middleware('role:admin')->group(function () {
        Route::get('/products', [MasterDataController::class, 'productsIndex'])->name('products.index');
        Route::get('/products/create', [MasterDataController::class, 'productsCreate'])->name('products.create');
        Route::post('/products', [MasterDataController::class, 'productsStore'])->name('products.store');
        Route::get('/products/{id}/edit', [MasterDataController::class, 'productsEdit'])->name('products.edit');
        Route::put('/products/{id}', [MasterDataController::class, 'productsUpdate'])->name('products.update');

        Route::get('/uoms', [MasterDataController::class, 'uomsIndex'])->name('uoms.index');
        Route::post('/uoms', [MasterDataController::class, 'uomsStore'])->name('uoms.store');
        Route::delete('/uoms/{id}', [MasterDataController::class, 'uomsDestroy'])->name('uoms.destroy');

        Route::get('/partners', [MasterDataController::class, 'partnersIndex'])->name('partners.index');
        Route::get('/partners/create', [MasterDataController::class, 'partnersCreate'])->name('partners.create');
        Route::post('/partners', [MasterDataController::class, 'partnersStore'])->name('partners.store');
        Route::get('/partners/{id}', [MasterDataController::class, 'partnersShow'])->name('partners.show');
        Route::get('/partners/{id}/edit', [MasterDataController::class, 'partnersEdit'])->name('partners.edit');
        Route::put('/partners/{id}', [MasterDataController::class, 'partnersUpdate'])->name('partners.update');

        Route::get('/warranty-plans', [MasterDataController::class, 'warrantyPlansIndex'])->name('warranty-plans.index');
        Route::post('/warranty-plans', [MasterDataController::class, 'warrantyPlansStore'])->name('warranty-plans.store');
        Route::put('/warranty-plans/{id}', [MasterDataController::class, 'warrantyPlansUpdate'])->name('warranty-plans.update');
    });

    // Admin Company, Document Settings & Security RBAC (Admin Only)
    Route::middleware('role:admin')->group(function () {
        Route::get('/admin/audit-logs', [AuditLogController::class, 'index'])->name('admin.audit-logs.index');
        Route::get('/admin/settings', [CompanySettingController::class, 'edit'])->name('admin.settings.edit');
        Route::put('/admin/settings', [CompanySettingController::class, 'update'])->name('admin.settings.update');

        // E-Invoice & E-Way Bill Gateway Configuration
        Route::get('/admin/settings/einvoice', [EInvoiceSettingController::class, 'edit'])->name('admin.settings.einvoice');
        Route::get('/admin/settings/einvoice/edit', [EInvoiceSettingController::class, 'edit'])->name('admin.settings.einvoice.edit');
        Route::put('/admin/settings/einvoice', [EInvoiceSettingController::class, 'update'])->name('admin.settings.einvoice.update');
        Route::post('/admin/settings/einvoice/test', [EInvoiceSettingController::class, 'testConnection'])->name('admin.settings.einvoice.test');

        // Statutory GST Tax Rates Master Management
        Route::prefix('admin/settings/tax-rates')->name('admin.settings.tax-rates.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\TaxRateController::class, 'index'])->name('index');
            Route::post('/', [\App\Http\Controllers\Admin\TaxRateController::class, 'store'])->name('store');
            Route::put('/{id}', [\App\Http\Controllers\Admin\TaxRateController::class, 'update'])->name('update');
            Route::delete('/{id}', [\App\Http\Controllers\Admin\TaxRateController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('settings/tax-rates')->name('settings.tax-rates.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\TaxRateController::class, 'index'])->name('index');
            Route::post('/', [\App\Http\Controllers\Admin\TaxRateController::class, 'store'])->name('store');
            Route::put('/{id}', [\App\Http\Controllers\Admin\TaxRateController::class, 'update'])->name('update');
            Route::delete('/{id}', [\App\Http\Controllers\Admin\TaxRateController::class, 'destroy'])->name('destroy');
        });

        // RBAC Role & Permission Matrix
        Route::get('/admin/roles', [RolePermissionController::class, 'index'])->name('admin.roles.index');
        Route::post('/admin/roles', [RolePermissionController::class, 'store'])->name('admin.roles.store');
        Route::post('/admin/roles/toggle', [RolePermissionController::class, 'toggle'])->name('admin.roles.toggle');
        Route::put('/admin/roles/{role}', [RolePermissionController::class, 'update'])->name('admin.roles.update');
        Route::delete('/admin/roles/{role}', [RolePermissionController::class, 'destroy'])->name('admin.roles.destroy');

        // Dynamic Sidebar Studio & Customizer
        Route::prefix('admin/sidebar')->name('admin.sidebar.')->group(function () {
            Route::get('/', [SidebarStudioController::class, 'index'])->name('index');
            Route::post('/', [SidebarStudioController::class, 'store'])->name('store');
            Route::put('/{id}', [SidebarStudioController::class, 'update'])->name('update');
            Route::put('/items/{id}', [SidebarStudioController::class, 'update'])->name('items.update');
            Route::patch('/{id}/toggle', [SidebarStudioController::class, 'toggle'])->name('toggle');
            Route::post('/reorder', [SidebarStudioController::class, 'reorder'])->name('reorder');
            Route::post('/reorder-sections', [SidebarStudioController::class, 'reorderSections'])->name('reorder-sections');
            Route::get('/reset', fn () => redirect()->route('admin.sidebar.index'));
            Route::post('/reset', [SidebarStudioController::class, 'reset'])->name('reset');
            Route::delete('/{id}', [SidebarStudioController::class, 'destroy'])->name('destroy');
        });
        Route::prefix('admin/sidebar/icons')->name('admin.sidebar.icons.')->middleware('can:sidebar.manage.global')->group(function () {
            Route::get('/', [CustomIconController::class, 'index'])->name('index');
            Route::post('/', [CustomIconController::class, 'store'])->name('store');
            Route::put('/{icon}', [CustomIconController::class, 'update'])->name('update');
            Route::delete('/{icon}', [CustomIconController::class, 'destroy'])->name('destroy');
        });

        // Error Pages Customization & Media Management
        Route::prefix('admin/settings/error-pages')->name('admin.settings.error-pages.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\ErrorPageSettingController::class, 'index'])->name('index');
            Route::get('/{code}/edit', [\App\Http\Controllers\Admin\ErrorPageSettingController::class, 'edit'])->name('edit');
            Route::put('/{code}', [\App\Http\Controllers\Admin\ErrorPageSettingController::class, 'update'])->name('update');
            Route::post('/{code}/reset', [\App\Http\Controllers\Admin\ErrorPageSettingController::class, 'reset'])->name('reset');
            Route::get('/{code}/preview', [\App\Http\Controllers\Admin\ErrorPageSettingController::class, 'preview'])->name('preview');
        });

        // User Directory & Role Assignments
        Route::get('/admin/users', [UserRoleController::class, 'index'])->name('admin.users.index');
        Route::get('/admin/users/create', [UserRoleController::class, 'create'])->name('admin.users.create');
        Route::post('/admin/users', [UserRoleController::class, 'store'])->name('admin.users.store');
        Route::get('/admin/users/edit', [UserRoleController::class, 'editGeneral'])->name('admin.users.edit_general');
        Route::get('/admin/users/{user}/edit', [UserRoleController::class, 'edit'])->name('admin.users.edit');
        Route::put('/admin/users/{user}', [UserRoleController::class, 'update'])->name('admin.users.update_user');
        Route::put('/admin/users/{user}/roles', [UserRoleController::class, 'update'])->name('admin.users.update');
        Route::put('/admin/users/{user}/password', [UserRoleController::class, 'resetPassword'])->name('admin.users.password');
        Route::delete('/admin/users/{user}', [UserRoleController::class, 'destroy'])->name('admin.users.destroy');
        Route::post('/admin/users/{user}/impersonate', [UserRoleController::class, 'impersonate'])->name('admin.users.impersonate');
    });

    // =========================================================================
    // Enterprise Workforce & HRMS Management Domain
    // =========================================================================
    Route::prefix('hrms')->name('hrms.')->group(function () {
        // 1. "My Workspace" Employee Self-Service Cockpit (All authenticated staff)
        Route::get('/my-workspace', [\App\Http\Controllers\HrmsWorkspaceController::class, 'index'])->name('my-workspace');
        Route::get('/workspace', [\App\Http\Controllers\HrmsWorkspaceController::class, 'index'])->name('workspace');

        // 2. Punch Clock / Attendance Live Endpoints
        Route::post('/attendance/check-in', [\App\Http\Controllers\HrmsAttendanceController::class, 'checkIn'])->name('attendance.check-in');
        Route::post('/attendance/punch', [\App\Http\Controllers\HrmsAttendanceController::class, 'checkIn'])->name('attendance.punch');
        Route::post('/attendance/check-out', [\App\Http\Controllers\HrmsAttendanceController::class, 'checkOut'])->name('attendance.check-out');
        Route::get('/attendance/status', [\App\Http\Controllers\HrmsAttendanceController::class, 'status'])->name('attendance.status');
        Route::get('/attendance', [\App\Http\Controllers\HrmsAttendanceController::class, 'index'])->name('attendance.index');
        Route::post('/attendance/manual', [\App\Http\Controllers\HrmsAttendanceController::class, 'manualStore'])->name('attendance.manual');

        // 3. Executive HR Command Center
        Route::get('/', [\App\Http\Controllers\HrmsController::class, 'dashboard'])->name('dashboard');

        // 4. Employee Directory, Sync & Lifecycle Governance
        Route::post('/employees/sync-users', [\App\Http\Controllers\EmployeeController::class, 'syncUsers'])->name('employees.sync-users');
        Route::post('/employees/{id}/resign', [\App\Http\Controllers\EmployeeController::class, 'resign'])->name('employees.resign');
        Route::post('/employees/{id}/rejoin', [\App\Http\Controllers\EmployeeController::class, 'rejoin'])->name('employees.rejoin');
        Route::post('/employees/{id}/salary-structure', [\App\Http\Controllers\EmployeeController::class, 'updateSalaryStructure'])->name('employees.salary-structure');
        Route::get('/employees', [\App\Http\Controllers\EmployeeController::class, 'index'])->name('employees.index');
        Route::get('/employees/create', [\App\Http\Controllers\EmployeeController::class, 'create'])->name('employees.create');
        Route::post('/employees', [\App\Http\Controllers\EmployeeController::class, 'store'])->name('employees.store');
        Route::get('/employees/{id}', [\App\Http\Controllers\EmployeeController::class, 'show'])->name('employees.show');
        Route::get('/employees/{id}/edit', [\App\Http\Controllers\EmployeeController::class, 'edit'])->name('employees.edit');
        Route::put('/employees/{id}', [\App\Http\Controllers\EmployeeController::class, 'update'])->name('employees.update');
        Route::delete('/employees/{id}', [\App\Http\Controllers\EmployeeController::class, 'destroy'])->name('employees.destroy');

        // 5. Employee Task Delegation Board
        Route::get('/tasks', [\App\Http\Controllers\EmployeeTaskController::class, 'index'])->name('tasks.index');
        Route::post('/tasks', [\App\Http\Controllers\EmployeeTaskController::class, 'store'])->name('tasks.store');
        Route::post('/tasks/self', [\App\Http\Controllers\EmployeeTaskController::class, 'storeSelf'])->name('tasks.store-self');
        Route::patch('/tasks/{id}/status', [\App\Http\Controllers\EmployeeTaskController::class, 'updateStatus'])->name('tasks.update-status');
        Route::delete('/tasks/{id}', [\App\Http\Controllers\EmployeeTaskController::class, 'destroy'])->name('tasks.destroy');

        // 6. Departments & Designations Structure
        Route::get('/departments', [\App\Http\Controllers\DepartmentController::class, 'index'])->name('departments.index');
        Route::post('/departments', [\App\Http\Controllers\DepartmentController::class, 'store'])->name('departments.store');
        Route::put('/departments/{id}', [\App\Http\Controllers\DepartmentController::class, 'update'])->name('departments.update');
        Route::delete('/departments/{id}', [\App\Http\Controllers\DepartmentController::class, 'destroy'])->name('departments.destroy');
        Route::post('/designations', [\App\Http\Controllers\DepartmentController::class, 'storeDesignation'])->name('designations.store');
        Route::put('/designations/{id}', [\App\Http\Controllers\DepartmentController::class, 'updateDesignation'])->name('designations.update');
        Route::delete('/designations/{id}', [\App\Http\Controllers\DepartmentController::class, 'destroyDesignation'])->name('designations.destroy');

        // 7. Statutory Payroll & Payslip PDF Generator
        Route::get('/payroll', [\App\Http\Controllers\HrmsPayrollController::class, 'index'])->name('payroll.index');
        Route::post('/payroll/generate', [\App\Http\Controllers\HrmsPayrollController::class, 'generate'])->name('payroll.generate');
        Route::post('/payroll/bulk-approve', [\App\Http\Controllers\HrmsPayrollController::class, 'bulkApprove'])->name('payroll.bulk-approve');
        Route::post('/payroll/bulk-pay', [\App\Http\Controllers\HrmsPayrollController::class, 'bulkPay'])->name('payroll.bulk-pay');
        Route::patch('/payroll/{id}/status', [\App\Http\Controllers\HrmsPayrollController::class, 'updateStatus'])->name('payroll.update-status');
        Route::get('/payroll/{id}/payslip', [\App\Http\Controllers\HrmsPayrollController::class, 'downloadPayslip'])->name('payroll.payslip');
        Route::get('/payroll/{id}', [\App\Http\Controllers\HrmsPayrollController::class, 'show'])->name('payroll.show');

        // 8. Leave Management & Approval Registry
        Route::get('/leaves', [\App\Http\Controllers\HrmsLeaveController::class, 'index'])->name('leaves.index');
        Route::post('/leaves/apply', [\App\Http\Controllers\HrmsLeaveController::class, 'apply'])->name('leaves.apply');
        Route::post('/leaves/{id}/approve', [\App\Http\Controllers\HrmsLeaveController::class, 'approve'])->name('leaves.approve');
        Route::post('/leaves/{id}/reject', [\App\Http\Controllers\HrmsLeaveController::class, 'reject'])->name('leaves.reject');
        Route::post('/leaves/{id}/cancel', [\App\Http\Controllers\HrmsLeaveController::class, 'cancel'])->name('leaves.cancel');

        // 9. Shifts & Geofenced Perimeter Master
        Route::get('/shifts', [\App\Http\Controllers\HrmsShiftController::class, 'index'])->name('shifts.index');
        Route::get('/shifts/roster', [\App\Http\Controllers\HrmsShiftController::class, 'roster'])->name('shifts.roster');
        Route::post('/shifts', [\App\Http\Controllers\HrmsShiftController::class, 'storeShift'])->name('shifts.store');
        Route::put('/shifts/{id}', [\App\Http\Controllers\HrmsShiftController::class, 'updateShift'])->name('shifts.update');
        Route::delete('/shifts/{id}', [\App\Http\Controllers\HrmsShiftController::class, 'destroyShift'])->name('shifts.destroy');
        Route::post('/shifts/{id}/assign-staff', [\App\Http\Controllers\HrmsShiftController::class, 'assignStaff'])->name('shifts.assign-staff');
        Route::post('/geofences', [\App\Http\Controllers\HrmsShiftController::class, 'storeGeofence'])->name('geofences.store');
        Route::put('/geofences/{id}', [\App\Http\Controllers\HrmsShiftController::class, 'updateGeofence'])->name('geofences.update');
        Route::delete('/geofences/{id}', [\App\Http\Controllers\HrmsShiftController::class, 'destroyGeofence'])->name('geofences.destroy');

        // 10. Disciplinary Fines & Penalties Engine
        Route::get('/fines', [\App\Http\Controllers\HrmsFineController::class, 'index'])->name('fines.index');
        Route::post('/fines', [\App\Http\Controllers\HrmsFineController::class, 'store'])->name('fines.store');
        Route::post('/fines/{id}/waive', [\App\Http\Controllers\HrmsFineController::class, 'waive'])->name('fines.waive');

        // 11. Confidential Employee Grievance & Complaint Desk
        Route::get('/grievances', [\App\Http\Controllers\HrmsGrievanceController::class, 'index'])->name('grievances.index');
        Route::post('/grievances', [\App\Http\Controllers\HrmsGrievanceController::class, 'store'])->name('grievances.store');
        Route::post('/grievances/{id}/status', [\App\Http\Controllers\HrmsGrievanceController::class, 'updateStatus'])->name('grievances.update-status');
    });

    // User Profile & Security Self-Service (All Authenticated Users)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/style', [ProfileController::class, 'updateStyle'])->name('profile.style');

    // Impersonation Exit (Accessible to any authenticated user who has an active impersonation session)
    Route::post('/impersonate/leave', [UserRoleController::class, 'leaveImpersonation'])->name('impersonate.leave');

    // In-App System Workflow Guide (All Authenticated Users)
    Route::get('/system-guide', [SystemGuideController::class, 'index'])->name('system.guide');
    Route::redirect('/guide', '/system-guide');
});
