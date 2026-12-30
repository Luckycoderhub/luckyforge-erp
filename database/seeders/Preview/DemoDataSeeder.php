<?php

namespace Database\Seeders\Preview;

use PDO;

final class DemoDataSeeder
{
    public function run(PDO $db): void
    {
        $insert = $db->prepare('INSERT INTO demo_records (code, module, item, context, status, amount) VALUES (?, ?, ?, ?, ?, ?) ON CONFLICT(code) DO NOTHING');
        foreach ([
            ['WO-01', 'production', 'Pump guard · Batch G24', '72 of 96 · Pune line A', 'In progress', 72],
            ['WO-02', 'production', 'Servo cabinet · Batch C19', '40 of 40 · Nashik line B', 'Complete', 40],
            ['WO-03', 'production', 'Motor plate · Batch M12', '60 of 80 · Pune line B', 'In progress', 60],
            ['WO-04', 'production', 'Drive bracket · Batch D10', '18 of 48 · Nashik line A', 'Inspection', 18],
            ['BOM-01', 'bom', 'Pump guard', '2 kg steel + 8 bolts · WO-01', 'Approved', 430],
            ['BOM-02', 'bom', 'Servo cabinet', 'Sheet steel + 2 hinges · WO-02', 'Approved', 2450],
            ['BOM-03', 'bom', 'Motor plate', '1.2 kg alloy · WO-03', 'Approved', 340],
            ['BOM-04', 'bom', 'Drive bracket', '0.8 kg steel · WO-04', 'Review', 195],
            ['SKU-01', 'stock', 'CR steel sheet', 'Raw material · Pune A1 · 800 kg', 'Available', 68000],
            ['SKU-02', 'stock', 'M8 flange bolt', 'Fasteners · Pune A2 · 960 pcs', 'Available', 3840],
            ['SKU-03', 'stock', 'Servo cabinet', 'Finished goods · Nashik B1 · 14 pcs', 'Reserved', 34300],
            ['SKU-04', 'stock', 'Alloy billet', 'Raw material · Pune B2 · 42 kg', 'Low stock', 10500],
            ['ST-01', 'ledger', 'CR steel sheet', 'Receipt · PO-01 · 500 kg', 'Inbound', 42500],
            ['ST-02', 'ledger', 'M8 flange bolt', 'Issue · WO-01 · 576 pcs', 'Consumed', 2304],
            ['ST-03', 'ledger', 'Servo cabinet', 'Output · WO-02 · 40 pcs', 'Inbound', 98000],
            ['ST-04', 'ledger', 'Alloy billet', 'Issue · WO-03 · 72 kg', 'Consumed', 18000],
            ['PO-01', 'purchase', 'Neel Arc Metals', '500 kg CR steel · Pune A1', 'Received', 42500],
            ['PO-02', 'purchase', 'Kiteform Fixings', '2,000 M8 bolts · Pune A2', 'In transit', 8000],
            ['PO-03', 'purchase', 'Ghat Alloy Works', '120 kg alloy · Pune B2', 'Ordered', 30000],
            ['PO-04', 'purchase', 'Loopline Parts', '80 cabinet hinges · Nashik', 'Received', 6400],
            ['SO-01', 'sales', 'Indigo Loom Systems', '26 servo cabinets · Surat', 'Delivered', 117000],
            ['SO-02', 'sales', 'Kaveri Motion Lab', '40 motor plates · Mysuru', 'Delivered', 28000],
            ['SO-03', 'sales', 'Malwa Rotor Co.', '48 pump guards · Indore', 'Delivered', 43200],
            ['SO-04', 'sales', 'Copperleaf Drives', '18 drive brackets · Pune', 'Processing', 9000],
            ['INV-01', 'finance', 'Indigo Loom Systems', 'SO-01 · UPI receipt', 'Paid', 117000],
            ['INV-02', 'finance', 'Kaveri Motion Lab', 'SO-02 · 30 day terms', 'Due', 28000],
            ['INV-03', 'finance', 'Malwa Rotor Co.', 'SO-03 · Bank receipt', 'Paid', 43200],
            ['DN-01', 'warehouse', 'Servo cabinets', 'SO-01 · Nashik to Surat', 'Delivered', 26],
            ['DN-02', 'warehouse', 'Motor plates', 'SO-02 · Pune to Mysuru', 'Delivered', 40],
            ['DN-03', 'warehouse', 'Pump guards', 'SO-03 · Pune to Indore', 'Delivered', 48],
            ['GP-01', 'gate', 'Nashik · Gate 2', 'DN-01 · Servo cabinets', 'Cleared', 26],
            ['GP-02', 'gate', 'Pune · Gate 1', 'DN-02 · Motor plates', 'Cleared', 40],
            ['GP-03', 'gate', 'Pune · Gate 3', 'DN-03 · Pump guards', 'Cleared', 48],
            ['EMP-01', 'hr', 'Mira Kulkarni', 'Pune · Line A · 07:00–15:00', 'Present', 8],
            ['EMP-02', 'hr', 'Dev Patil', 'Nashik · Line B · 08:00–16:00', 'Present', 8],
            ['EMP-03', 'hr', 'Nila Sen', 'Pune · Quality · 10:00–14:00', 'Half day', 4],
            ['EMP-04', 'hr', 'Kabir Joshi', 'Nashik · Stores · 08:00–15:00', 'Present', 7],
            ['PRJ-01', 'projects', 'Enclosure line upgrade', 'Nashik · Servo cabinets', 'Testing', 85],
            ['PRJ-02', 'projects', 'Guard tooling', 'Pune · Pump guards', 'Build', 62],
            ['PRJ-03', 'projects', 'Assembly cell', 'Nashik · Drive brackets', 'Planning', 25],
            ['CLM-01', 'quality', 'Latch alignment', 'SO-01 · Servo cabinet', 'Resolved', 2],
            ['CLM-02', 'quality', 'Edge finish', 'SO-02 · Motor plate', 'Review', 4],
            ['CLM-03', 'quality', 'Coating inspection', 'SO-03 · Pump guard', 'Resolved', 3],
            ['LEAD-01', 'crm', 'Lotus Rail Labs', 'Bengaluru · Servo cabinets', 'Proposal', 135000],
            ['LEAD-02', 'crm', 'Granite Motion', 'Pune · Drive brackets', 'Qualified', 32000],
            ['LEAD-03', 'crm', 'Surya Loom Lab', 'Surat · Pump guards', 'Negotiation', 54000],
        ] as $row) {
            $insert->execute($row);
        }
    }
}
