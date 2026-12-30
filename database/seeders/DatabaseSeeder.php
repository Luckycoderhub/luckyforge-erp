<?php

namespace Database\Seeders;

use App\Enums\BomStatus;
use App\Enums\DeliveryNoteStatus;
use App\Enums\InvoiceStatus;
use App\Enums\ManufacturingOrderStatus;
use App\Enums\OperationStatus;
use App\Enums\ProductType;
use App\Enums\Role;
use App\Enums\SalesOrderStatus;
use App\Enums\StockMovementType;
use App\Models\Bom;
use App\Models\BomItem;
use App\Models\CompanySetting;
use App\Models\DeliveryItem;
use App\Models\DeliveryNote;
use App\Models\Invoice;
use App\Models\ManufacturingOperation;
use App\Models\ManufacturingOrder;
use App\Models\Partner;
use App\Models\Product;
use App\Models\ProductWarranty;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\SalesOrderService;
use App\Models\UnitOfMeasure;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use App\Models\WarrantyClaim;
use App\Models\WarrantyPlan;
use App\Services\InventoryService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new \RuntimeException('Demo accounts require a local or testing environment.');
        }

        // 1. System Users
        $defaultPassword = Hash::make('password');

        $admin = User::updateOrCreate(
            ['email' => 'admin@enterprise.local'],
            [
                'name' => 'Aarav Sharma (System Admin)',
                'password' => $defaultPassword,
                'role' => Role::ADMIN,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $salesRep = User::updateOrCreate(
            ['email' => 'sales@enterprise.local'],
            [
                'name' => 'Pooja Patel (Sales Lead)',
                'password' => $defaultPassword,
                'role' => Role::SALES_REP,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $hrUser = User::updateOrCreate(
            ['email' => 'hr@enterprise.local'],
            [
                'name' => 'Sneha Kulkarni (HR Manager)',
                'password' => Hash::make('password123'),
                'role' => Role::HR_MANAGER,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        // Keep standard operational demo role logins for test suite compatibility
        $roleUsers = [
            ['email' => 'admin@erp.local', 'name' => 'Aarav Sharma (System Admin)', 'role' => Role::ADMIN],
            ['email' => 'admin@luckyforge.local', 'name' => 'Aarav Sharma (System Admin)', 'role' => Role::ADMIN],
            ['email' => 'production@erp.local', 'name' => 'Rajesh Deshmukh (Production Lead)', 'role' => Role::PRODUCTION_MANAGER],
            ['email' => 'purchasing@erp.local', 'name' => 'Elena Rostova (Purchasing Officer)', 'role' => Role::PURCHASING_OFFICER],
            ['email' => 'sales@erp.local', 'name' => 'Pooja Patel (Sales Lead)', 'role' => Role::SALES_REP],
            ['email' => 'pooja.patel@luckyforge.local', 'name' => 'Pooja Patel (Sales Lead)', 'role' => Role::SALES_REP],
            ['email' => 'projects@erp.local', 'name' => 'Rohan Verma (Project Manager)', 'role' => Role::PROJECT_MANAGER],
            ['email' => 'rohan.verma@luckyforge.local', 'name' => 'Rohan Verma (Project Manager)', 'role' => Role::PROJECT_MANAGER],
            ['email' => 'inventory@erp.local', 'name' => 'Amit Tiwari (Warehouse Officer)', 'role' => Role::INVENTORY_CLERK],
            ['email' => 'amit.tiwari@luckyforge.local', 'name' => 'Amit Tiwari (Warehouse Officer)', 'role' => Role::INVENTORY_CLERK],
            ['email' => 'vikram.malhotra@luckyforge.local', 'name' => 'Vikram Malhotra (Quality Inspector)', 'role' => Role::QUALITY_INSPECTOR],
            ['email' => 'sneha.kulkarni@luckyforge.local', 'name' => 'Sneha Kulkarni (HR Manager)', 'role' => Role::HR_MANAGER],
            ['email' => 'rajesh.deshmukh@luckyforge.local', 'name' => 'Rajesh Deshmukh (Production Lead)', 'role' => Role::PRODUCTION_MANAGER],
        ];

        foreach ($roleUsers as $ru) {
            User::updateOrCreate(
                ['email' => $ru['email']],
                [
                    'name' => $ru['name'],
                    'password' => $defaultPassword,
                    'role' => $ru['role'],
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );
        }

        // 2. Company Profile
        CompanySetting::updateOrCreate(
            ['id' => 1],
            [
                'company_name' => 'LuckyForge ERP',
                'company_tagline' => 'Advanced Heavy Fabrication & Industrial Automation',
                'tax_id' => 'GSTIN23AAACS1234F1Z5',
                'email' => 'billing@enterprisepro.local',
                'phone' => '+91 (755) 490-1200',
                'address' => 'Plot 44, Industrial Area Sector B, Govindpura, Bhopal, Madhya Pradesh, India - 462023',
                'currency_symbol' => '₹',
                'default_tax_rate' => 18.00,
                'bank_name' => 'State Bank of India',
                'bank_account_number' => 'DEMO-000000',
                'bank_account_name' => 'LuckyForge ERP',
                'bank_swift_bic' => 'DEMO0000000',
            ]
        );

        // 2b. Statutory GST Tax Rates
        $this->call(TaxRateSeeder::class);

        // 3. Units of Measure
        $uomPcs = UnitOfMeasure::firstOrCreate(['code' => 'PCS'], ['name' => 'Pieces', 'symbol' => 'pcs']);
        $uomKg = UnitOfMeasure::firstOrCreate(['code' => 'KG'], ['name' => 'Kilogram', 'symbol' => 'kg']);
        $uomMtr = UnitOfMeasure::firstOrCreate(['code' => 'MTR'], ['name' => 'Meters', 'symbol' => 'm']);
        $uomLtr = UnitOfMeasure::firstOrCreate(['code' => 'LTR'], ['name' => 'Liters', 'symbol' => 'L']);

        // 4. Warranty Master Policies
        $plan6m = WarrantyPlan::updateOrCreate(
            ['code' => 'WAR-06M-STD'],
            [
                'name' => '6-Month Standard Workmanship Warranty',
                'duration_months' => 6,
                'max_claims' => null, // Unlimited
                'coverage_type' => 'parts_only',
                'terms_and_conditions' => 'Covers manufacturing mechanical defects. Excludes accidental wear.',
                'is_active' => true,
            ]
        );

        $plan1yr = WarrantyPlan::updateOrCreate(
            ['code' => 'WAR-12M-CMP'],
            [
                'name' => '1-Year Comprehensive Factory Warranty',
                'duration_months' => 12,
                'max_claims' => null, // Unlimited
                'coverage_type' => 'comprehensive',
                'terms_and_conditions' => 'Full replacement and labor warranty for 365 calendar days.',
                'is_active' => true,
            ]
        );

        $plan1time = WarrantyPlan::updateOrCreate(
            ['code' => 'WAR-1YR-1TIME'],
            [
                'name' => '1-Year One-Time Replacement Warranty',
                'duration_months' => 12,
                'max_claims' => 1, // Single claim limit
                'coverage_type' => 'one_time_replacement',
                'terms_and_conditions' => 'Covers exactly one free replacement event. Subsequent service is billable.',
                'is_active' => true,
            ]
        );

        // 5. Warehouses & Clean Coordinate Bins
        $whRaw = Warehouse::updateOrCreate(
            ['code' => 'WH-RAW-01'],
            [
                'name' => 'Raw Materials Logistics Hub',
                'location' => 'Building A, Industrial Park Sector 4, Govindpura',
                'is_active' => true,
            ]
        );

        $whFg = Warehouse::updateOrCreate(
            ['code' => 'WH-FG-01'],
            [
                'name' => 'Finished Goods Distribution Center',
                'location' => 'Building C, Gate 2 Logistics Park, Govindpura',
                'is_active' => true,
            ]
        );

        // Clean Raw Material Bins (Aisle A01: Heavy Sheets, Aisle A02: Fasteners & Hardware)
        $rawBins = [
            ['code' => 'A01-R01-S1-B01', 'aisle' => 'A01', 'rack' => 'R01', 'shelf' => 'S1', 'bin' => 'B01', 'max_capacity' => 2000.00],
            ['code' => 'A01-R01-S1-B02', 'aisle' => 'A01', 'rack' => 'R01', 'shelf' => 'S1', 'bin' => 'B02', 'max_capacity' => 2000.00],
            ['code' => 'A01-R01-S2-B01', 'aisle' => 'A01', 'rack' => 'R01', 'shelf' => 'S2', 'bin' => 'B01', 'max_capacity' => 1500.00],
            ['code' => 'A02-R01-S1-B01', 'aisle' => 'A02', 'rack' => 'R01', 'shelf' => 'S1', 'bin' => 'B01', 'max_capacity' => 500.00],
            ['code' => 'A02-R01-S1-B02', 'aisle' => 'A02', 'rack' => 'R01', 'shelf' => 'S1', 'bin' => 'B02', 'max_capacity' => 500.00],
            ['code' => 'A02-R01-S2-B01', 'aisle' => 'A02', 'rack' => 'R01', 'shelf' => 'S2', 'bin' => 'B01', 'max_capacity' => 400.00],
        ];
        $createdRawBins = [];
        foreach ($rawBins as $b) {
            $createdRawBins[$b['code']] = WarehouseLocation::updateOrCreate(
                ['warehouse_id' => $whRaw->id, 'code' => $b['code']],
                array_merge($b, ['is_active' => true])
            );
        }

        // Clean Finished Goods Bins (Aisle FG01: Enclosures, Aisle FG02: Workstations)
        $fgBins = [
            ['code' => 'FG01-R01-S1-B01', 'aisle' => 'FG01', 'rack' => 'R01', 'shelf' => 'S1', 'bin' => 'B01', 'max_capacity' => 50.00],
            ['code' => 'FG01-R01-S1-B02', 'aisle' => 'FG01', 'rack' => 'R01', 'shelf' => 'S1', 'bin' => 'B02', 'max_capacity' => 50.00],
            ['code' => 'FG02-R01-S1-B01', 'aisle' => 'FG02', 'rack' => 'R01', 'shelf' => 'S1', 'bin' => 'B01', 'max_capacity' => 30.00],
            ['code' => 'FG02-R01-S1-B02', 'aisle' => 'FG02', 'rack' => 'R01', 'shelf' => 'S1', 'bin' => 'B02', 'max_capacity' => 30.00],
        ];
        $createdFgBins = [];
        foreach ($fgBins as $b) {
            $createdFgBins[$b['code']] = WarehouseLocation::updateOrCreate(
                ['warehouse_id' => $whFg->id, 'code' => $b['code']],
                array_merge($b, ['is_active' => true])
            );
        }

        // 6. Products Catalog
        $steel = Product::updateOrCreate(
            ['sku' => 'RAW-STL-01'],
            [
                'name' => 'Steel Sheet 2mm Cold-Rolled',
                'hsn_code' => '7208',
                'type' => ProductType::RAW_MATERIAL,
                'unit_of_measure_id' => $uomKg->id,
                'standard_cost' => 85.0000,
                'selling_price' => 120.0000,
                'is_active' => true,
            ]
        );

        $tubing = Product::updateOrCreate(
            ['sku' => 'RAW-TUB-50'],
            [
                'name' => 'Square Steel Tubing 50x50x2mm',
                'hsn_code' => '7306',
                'type' => ProductType::RAW_MATERIAL,
                'unit_of_measure_id' => $uomMtr->id,
                'standard_cost' => 140.0000,
                'selling_price' => 195.0000,
                'is_active' => true,
            ]
        );

        $hinges = Product::updateOrCreate(
            ['sku' => 'RAW-HNG-01'],
            [
                'name' => 'Heavy Duty Steel Hinges (100mm)',
                'hsn_code' => '8302',
                'type' => ProductType::RAW_MATERIAL,
                'unit_of_measure_id' => $uomPcs->id,
                'standard_cost' => 45.0000,
                'selling_price' => 70.0000,
                'is_active' => true,
            ]
        );

        $lock = Product::updateOrCreate(
            ['sku' => 'RAW-LCK-01'],
            [
                'name' => 'Industrial Cam Lock with Master Key',
                'hsn_code' => '8301',
                'type' => ProductType::RAW_MATERIAL,
                'unit_of_measure_id' => $uomPcs->id,
                'standard_cost' => 110.0000,
                'selling_price' => 165.0000,
                'is_active' => true,
            ]
        );

        $castors = Product::updateOrCreate(
            ['sku' => 'RAW-CST-01'],
            [
                'name' => 'Heavy Duty Locking Swivel Castors 150mm',
                'hsn_code' => '8302',
                'type' => ProductType::RAW_MATERIAL,
                'unit_of_measure_id' => $uomPcs->id,
                'standard_cost' => 320.0000,
                'selling_price' => 480.0000,
                'is_active' => true,
            ]
        );

        // Finished Goods with default warranty associations & default storage bins
        $cabinet = Product::updateOrCreate(
            ['sku' => 'CAB-IND-01'],
            [
                'name' => 'Industrial Metal Cabinet (Standard Enclosure)',
                'hsn_code' => '9403',
                'type' => ProductType::FINISHED_GOODS,
                'unit_of_measure_id' => $uomPcs->id,
                'warranty_plan_id' => $plan1yr->id,
                'default_warehouse_location_id' => $createdFgBins['FG01-R01-S1-B01']->id,
                'standard_cost' => 12500.0000,
                'selling_price' => 25000.0000,
                'is_active' => true,
            ]
        );

        $workstation = Product::updateOrCreate(
            ['sku' => 'WB-HD-200'],
            [
                'name' => 'Heavy-Duty Mobile Workstation (2000mm)',
                'hsn_code' => '9403',
                'type' => ProductType::FINISHED_GOODS,
                'unit_of_measure_id' => $uomPcs->id,
                'warranty_plan_id' => $plan1time->id,
                'default_warehouse_location_id' => $createdFgBins['FG02-R01-S1-B01']->id,
                'standard_cost' => 22000.0000,
                'selling_price' => 42000.0000,
                'is_active' => true,
            ]
        );

        // 7. Establish Clean Initial Inventory Ledger with Exact Bin Coordinates
        /** @var InventoryService $invService */
        $invService = app(InventoryService::class);

        // 350 kg Steel in A01-R01-S1-B01
        $invService->recordMovement(
            product: $steel,
            warehouse: $whRaw,
            type: StockMovementType::INITIAL_STOCK,
            direction: 'in',
            quantity: 350.0000,
            unitCost: 85.0000,
            notes: 'Initial stock intake into heavy rack',
            location: $createdRawBins['A01-R01-S1-B01']
        );

        // 120 m Tubing in A01-R01-S1-B02
        $invService->recordMovement(
            product: $tubing,
            warehouse: $whRaw,
            type: StockMovementType::INITIAL_STOCK,
            direction: 'in',
            quantity: 120.0000,
            unitCost: 140.0000,
            notes: 'Initial stock profile storage',
            location: $createdRawBins['A01-R01-S1-B02']
        );

        // 150 pcs Hinges in A02-R01-S1-B01
        $invService->recordMovement(
            product: $hinges,
            warehouse: $whRaw,
            type: StockMovementType::INITIAL_STOCK,
            direction: 'in',
            quantity: 150.0000,
            unitCost: 45.0000,
            notes: 'Hardware bin intake',
            location: $createdRawBins['A02-R01-S1-B01']
        );

        // 40 pcs Locks in A02-R01-S1-B02
        $invService->recordMovement(
            product: $lock,
            warehouse: $whRaw,
            type: StockMovementType::INITIAL_STOCK,
            direction: 'in',
            quantity: 40.0000,
            unitCost: 110.0000,
            notes: 'Security hardware intake',
            location: $createdRawBins['A02-R01-S1-B02']
        );

        // 12 pcs Cabinets in FG01-R01-S1-B01
        $invService->recordMovement(
            product: $cabinet,
            warehouse: $whFg,
            type: StockMovementType::INITIAL_STOCK,
            direction: 'in',
            quantity: 12.0000,
            unitCost: 12500.0000,
            notes: 'Finished goods storage bay',
            location: $createdFgBins['FG01-R01-S1-B01']
        );

        // 6 pcs Workstations in FG02-R01-S1-B01
        $invService->recordMovement(
            product: $workstation,
            warehouse: $whFg,
            type: StockMovementType::INITIAL_STOCK,
            direction: 'in',
            quantity: 6.0000,
            unitCost: 22000.0000,
            notes: 'Assembly staging bay',
            location: $createdFgBins['FG02-R01-S1-B01']
        );

        // 8. Commercial Partner Accounts
        $this->call(PartnerSeeder::class);
        $customer = Partner::where('partner_number', 'CUST-0001')->firstOrFail();
        $supplier = Partner::where('partner_number', 'SUPP-0001')->firstOrFail();

        // 9. Bill of Materials (BOM Recipes)
        $bomCabinet = Bom::updateOrCreate(
            ['bom_number' => 'BOM-CAB-001'],
            [
                'product_id' => $cabinet->id,
                'output_quantity' => 1.0000,
                'revision' => 1,
                'status' => BomStatus::APPROVED,
                'is_active' => true,
                'notes' => 'Master engineering production formula for 1 standard enclosure.',
            ]
        );
        BomItem::updateOrCreate(['bom_id' => $bomCabinet->id, 'product_id' => $steel->id], ['quantity' => 18.0000, 'scrap_percentage' => 0.00]);
        BomItem::updateOrCreate(['bom_id' => $bomCabinet->id, 'product_id' => $hinges->id], ['quantity' => 4.0000, 'scrap_percentage' => 0.00]);
        BomItem::updateOrCreate(['bom_id' => $bomCabinet->id, 'product_id' => $lock->id], ['quantity' => 1.0000, 'scrap_percentage' => 0.00]);

        // 10. Sample Completed Sales Order with Dispatched Delivery & Auto-Activated Warranty
        $so = SalesOrder::firstOrCreate(
            ['so_number' => 'SO-2026-WAR-001'],
            [
                'customer_id' => $customer->id,
                'order_date' => now()->subDays(5),
                'delivery_due_date' => now()->addDays(5),
                'status' => SalesOrderStatus::DELIVERED,
                'total_amount' => 60000.0000,
                'notes' => 'Contract includes on-site installation and factory safety calibration certificate.',
            ]
        );

        $soItem = SalesOrderItem::firstOrCreate(
            ['sales_order_id' => $so->id, 'product_id' => $cabinet->id],
            [
                'warranty_plan_id' => $plan1yr->id,
                'ordered_quantity' => 2.0000,
                'reserved_quantity' => 0.0000,
                'delivered_quantity' => 2.0000,
                'unit_price' => 25000.0000,
                'total_price' => 50000.0000,
            ]
        );

        SalesOrderService::firstOrCreate(
            ['sales_order_id' => $so->id, 'service_name' => 'On-Site Structural Installation & Leveling'],
            ['charge_amount' => 7500.0000, 'notes' => 'Includes anchor drilling and bubble-level verification']
        );

        SalesOrderService::firstOrCreate(
            ['sales_order_id' => $so->id, 'service_name' => 'Factory Safety Calibration Certificate'],
            ['charge_amount' => 2500.0000, 'notes' => 'Issued by Lead Quality Inspector']
        );

        // Dispatched Delivery Note
        $dn = DeliveryNote::firstOrCreate(
            ['delivery_number' => 'DN-2026-WAR-001'],
            [
                'sales_order_id' => $so->id,
                'warehouse_id' => $whFg->id,
                'delivery_date' => now()->subDays(2),
                'status' => DeliveryNoteStatus::DISPATCHED,
                'shipping_carrier' => 'Metro Express Logistics',
                'tracking_number' => 'MEL-EXP-8899',
            ]
        );

        DeliveryItem::firstOrCreate(
            ['delivery_note_id' => $dn->id, 'sales_order_item_id' => $soItem->id],
            [
                'product_id' => $cabinet->id,
                'warehouse_location_id' => $createdFgBins['FG01-R01-S1-B01']->id,
                'quantity' => 2.0000,
            ]
        );

        // Auto-generated Product Warranty
        $activeWarranty = ProductWarranty::firstOrCreate(
            ['warranty_number' => 'WAR-20261023-71088'],
            [
                'serial_number' => 'SN-2KJCYACTIZ',
                'customer_id' => $customer->id,
                'product_id' => $cabinet->id,
                'warranty_plan_id' => $plan1yr->id,
                'sales_order_id' => $so->id,
                'delivery_note_id' => $dn->id,
                'start_date' => now()->subDays(2),
                'end_date' => now()->subDays(2)->addMonths(12),
                'status' => 'active',
                'notes' => 'Auto-activated on Delivery Note DN-2026-WAR-001',
            ]
        );

        // Log In-Warranty Service Claim
        WarrantyClaim::firstOrCreate(
            ['claim_number' => 'CLM-20261023-J3LE'],
            [
                'product_warranty_id' => $activeWarranty->id,
                'customer_id' => $customer->id,
                'claim_date' => now()->subDay(),
                'reported_defect' => 'Cabinet upper hinge pivot binding under mechanical load.',
                'priority' => 'high',
                'status' => 'submitted',
                'resolution_type' => 'free_repair',
                'service_charge' => 0.0000,
                'diagnostic_notes' => 'Customer reported friction during shift operation. Service engineer scheduled.',
            ]
        );

        // Commercial Invoice with Tax Snapshot
        $gst18 = \App\Models\TaxRate::where('code', 'GST_18')->first();
        Invoice::firstOrCreate(
            ['invoice_number' => 'INV-20261023-101'],
            [
                'sales_order_id' => $so->id,
                'customer_id' => $customer->id,
                'invoice_date' => now()->subDays(2),
                'subtotal_amount' => 50847.4576,
                'tax_rate_id' => $gst18?->id,
                'tax_rate' => 18.00,
                'cgst_rate' => 9.00,
                'cgst_amount' => 4576.2712,
                'sgst_rate' => 9.00,
                'sgst_amount' => 4576.2712,
                'tax_amount' => 9152.5424,
                'total_amount' => 60000.0000,
                'paid_amount' => 60000.0000,
                'status' => InvoiceStatus::PAID,
                'notes' => 'Settled via RTGS remittance.',
            ]
        );

        // 11. Sample In-Progress Manufacturing Order for Kanban Board
        $mo = ManufacturingOrder::firstOrCreate(
            ['mo_number' => 'MO-20261023-001'],
            [
                'product_id' => $workstation->id,
                'bom_id' => $bomCabinet->id,
                'source_warehouse_id' => $whRaw->id,
                'destination_warehouse_id' => $whFg->id,
                'planned_quantity' => 5.0000,
                'completed_quantity' => 0.0000,
                'status' => ManufacturingOrderStatus::IN_PROGRESS,
                'planned_start_date' => now(),
                'planned_end_date' => now()->addDays(3),
                'actual_start_date' => now(),
            ]
        );

        ManufacturingOperation::firstOrCreate(['manufacturing_order_id' => $mo->id, 'sequence' => 1], ['name' => 'Laser Cutting', 'status' => OperationStatus::COMPLETED, 'completed_at' => now()->subHours(4)]);
        ManufacturingOperation::firstOrCreate(['manufacturing_order_id' => $mo->id, 'sequence' => 2], ['name' => 'CNC Bending', 'status' => OperationStatus::IN_PROGRESS]);
        ManufacturingOperation::firstOrCreate(['manufacturing_order_id' => $mo->id, 'sequence' => 3], ['name' => 'MIG Welding', 'status' => OperationStatus::PENDING]);
        ManufacturingOperation::firstOrCreate(['manufacturing_order_id' => $mo->id, 'sequence' => 4], ['name' => 'Powder Coating', 'status' => OperationStatus::PENDING]);
        ManufacturingOperation::firstOrCreate(['manufacturing_order_id' => $mo->id, 'sequence' => 5], ['name' => 'Assembly & Rigging', 'status' => OperationStatus::PENDING]);
        ManufacturingOperation::firstOrCreate(['manufacturing_order_id' => $mo->id, 'sequence' => 6], ['name' => 'QC Inspection', 'status' => OperationStatus::PENDING]);

        // 12. Seed Master Configuration, Taxes, Error Pages, RBAC Matrix & Navigation
        $this->call([
            TaxRateSeeder::class,
            ErrorPageSettingSeeder::class,
            RbacSeeder::class,
            EmployeeSeeder::class,
            DemoDataSeeder::class,
        ]);

        \App\Models\SidebarItem::resetToDefaults();
    }
}
