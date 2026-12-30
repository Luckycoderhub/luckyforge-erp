<x-layouts.app title="ERP Operational Workflow Guide" :breadcrumbs="['Operations' => '#', 'Workflow Guide' => '']">
    <div class="max-w-5xl mx-auto space-y-6">
        {{-- Hero Introduction Card --}}
        <div class="theme-card rounded-xl border p-5 sm:p-6 shadow-sm relative overflow-hidden">
            <div class="relative z-10">
                <div class="flex items-center gap-2 mb-2">
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold tracking-wider uppercase bg-indigo-500/10 text-indigo-500 border border-indigo-500/20">
                        Operational Blueprint
                    </span>
                    <span class="theme-muted text-[11px] font-mono">v1.0 Modular Monolith</span>
                </div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight mb-2">
                    Enterprise ERP Operational Flow & Manufacturing Lifecycle
                </h1>
                <p class="theme-muted text-xs leading-relaxed max-w-3xl">
                    This comprehensive operations manual outlines the end-to-end discrete manufacturing, supply chain, and double-entry financial workflow governing this ERP system. Every transition is strictly audited in an immutable stock ledger.
                </p>
            </div>
        </div>

        {{-- Section 1: 8-Stage Interactive Lifecycle Pipeline --}}
        <x-card title="1. The 8-Stage Operational Pipeline" subtitle="End-to-end discrete manufacturing lifecycle from customer demand to cash collection">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                {{-- Stage 1 --}}
                <div class="p-3 rounded-lg border theme-card relative space-y-1.5 hover:border-indigo-500/40 transition-colors">
                    <div class="flex items-center justify-between">
                        <span class="w-6 h-6 rounded-full bg-indigo-600 text-white font-mono font-bold text-xs flex items-center justify-center">1</span>
                        <x-badge type="neutral">Prerequisite</x-badge>
                    </div>
                    <h3 class="text-xs font-bold">Master Data & Engineering</h3>
                    <p class="theme-muted text-[11px] leading-snug">
                        Maintain Units of Measure (UoM), raw materials, subassemblies, and multi-level Bills of Materials (BOM) with strict circularity prevention.
                    </p>
                    <div class="text-[10px] font-mono text-indigo-400">Products • BOMs • Partners</div>
                </div>

                {{-- Stage 2 --}}
                <div class="p-3 rounded-lg border theme-card relative space-y-1.5 hover:border-indigo-500/40 transition-colors">
                    <div class="flex items-center justify-between">
                        <span class="w-6 h-6 rounded-full bg-indigo-600 text-white font-mono font-bold text-xs flex items-center justify-center">2</span>
                        <x-badge type="brand">Demand Intake</x-badge>
                    </div>
                    <h3 class="text-xs font-bold">Sales Order & ATP Check</h3>
                    <p class="theme-muted text-[11px] leading-snug">
                        Customer orders are registered with live Available-to-Promise (ATP) stock preview across warehouses before confirming reservations.
                    </p>
                    <div class="text-[10px] font-mono text-indigo-400">SO Intake • Stock Matrix</div>
                </div>

                {{-- Stage 3 --}}
                <div class="p-3 rounded-lg border theme-card relative space-y-1.5 hover:border-indigo-500/40 transition-colors">
                    <div class="flex items-center justify-between">
                        <span class="w-6 h-6 rounded-full bg-indigo-600 text-white font-mono font-bold text-xs flex items-center justify-center">3</span>
                        <x-badge type="warning">MRP Engine</x-badge>
                    </div>
                    <h3 class="text-xs font-bold">Production Planning</h3>
                    <p class="theme-muted text-[11px] leading-snug">
                        Explodes BOM requirements against current free stock and active allocations to generate net Material Shortage Requisitions.
                    </p>
                    <div class="text-[10px] font-mono text-indigo-400">Gross-to-Net • Requisitions</div>
                </div>

                {{-- Stage 4 --}}
                <div class="p-3 rounded-lg border theme-card relative space-y-1.5 hover:border-indigo-500/40 transition-colors">
                    <div class="flex items-center justify-between">
                        <span class="w-6 h-6 rounded-full bg-indigo-600 text-white font-mono font-bold text-xs flex items-center justify-center">4</span>
                        <x-badge type="warning">Procurement</x-badge>
                    </div>
                    <h3 class="text-xs font-bold">Purchasing & Intake (GRN)</h3>
                    <p class="theme-muted text-[11px] leading-snug">
                        Shortage-prefilled Purchase Orders are issued to vendors. Upon delivery, Goods Receipts (GRN) verify quantities and increment warehouse stock.
                    </p>
                    <div class="text-[10px] font-mono text-indigo-400">Vendor PO • Goods Receipt</div>
                </div>

                {{-- Stage 5 --}}
                <div class="p-3 rounded-lg border theme-card relative space-y-1.5 hover:border-indigo-500/40 transition-colors">
                    <div class="flex items-center justify-between">
                        <span class="w-6 h-6 rounded-full bg-indigo-600 text-white font-mono font-bold text-xs flex items-center justify-center">5</span>
                        <x-badge type="brand">Fabrication</x-badge>
                    </div>
                    <h3 class="text-xs font-bold">Manufacturing Execution</h3>
                    <p class="theme-muted text-[11px] leading-snug">
                        Release Work Orders, issue raw materials with strict on-hand availability checks, complete step-by-step routing operations, and post output.
                    </p>
                    <div class="text-[10px] font-mono text-indigo-400">Work Orders • Material Issue</div>
                </div>

                {{-- Stage 6 --}}
                <div class="p-3 rounded-lg border theme-card relative space-y-1.5 hover:border-indigo-500/40 transition-colors">
                    <div class="flex items-center justify-between">
                        <span class="w-6 h-6 rounded-full bg-indigo-600 text-white font-mono font-bold text-xs flex items-center justify-center">6</span>
                        <x-badge type="success">Fulfillment</x-badge>
                    </div>
                    <h3 class="text-xs font-bold">Delivery Dispatches</h3>
                    <p class="theme-muted text-[11px] leading-snug">
                        Generate official Delivery Notes from finished goods inventory, decrementing reservations and dispatching goods via logistics carriers.
                    </p>
                    <div class="text-[10px] font-mono text-indigo-400">Delivery Notes • Waybills</div>
                </div>

                {{-- Stage 7 --}}
                <div class="p-3 rounded-lg border theme-card relative space-y-1.5 hover:border-indigo-500/40 transition-colors">
                    <div class="flex items-center justify-between">
                        <span class="w-6 h-6 rounded-full bg-indigo-600 text-white font-mono font-bold text-xs flex items-center justify-center">7</span>
                        <x-badge type="success">Finance</x-badge>
                    </div>
                    <h3 class="text-xs font-bold">Invoicing & Settlement</h3>
                    <p class="theme-muted text-[11px] leading-snug">
                        Issue Commercial Invoices with dynamic company banking details, track remitted customer payments, and maintain live balance tracking.
                    </p>
                    <div class="text-[10px] font-mono text-indigo-400">Invoices • Wire Remittance</div>
                </div>

                {{-- Stage 8 --}}
                <div class="p-3 rounded-lg border theme-card relative space-y-1.5 hover:border-indigo-500/40 transition-colors">
                    <div class="flex items-center justify-between">
                        <span class="w-6 h-6 rounded-full bg-indigo-600 text-white font-mono font-bold text-xs flex items-center justify-center">8</span>
                        <x-badge type="brand">Auditability</x-badge>
                    </div>
                    <h3 class="text-xs font-bold">Immutable Stock Ledger</h3>
                    <p class="theme-muted text-[11px] leading-snug">
                        Every stock transaction is permanently logged with directional debit/credit records. Stock is never updated in-place or permitted to drop below zero.
                    </p>
                    <div class="text-[10px] font-mono text-indigo-400">Stock Movements • Non-Negative</div>
                </div>
            </div>
        </x-card>

        {{-- Section 2: Concrete Real-World Walkthrough (WB-HD-200 Workstation) --}}
        <x-card title="2. Concrete Walkthrough: Heavy-Duty Mobile Workstation (WB-HD-200)" subtitle="Step-by-step trace of how a single finished good transitions through the ERP">
            <div class="space-y-4 text-xs">
                <div class="p-3 rounded-md bg-indigo-500/5 border border-indigo-500/20">
                    <p class="font-semibold text-indigo-400 mb-1">Scenario Goal:</p>
                    <p class="theme-muted leading-relaxed">
                        Customer <strong class="text-slate-200">Apex Dynamics India</strong> places an order for <strong>10 units</strong> of <span class="font-mono text-indigo-400">WB-HD-200</span> (Heavy-Duty Mobile Workstation 2000mm). The warehouse currently holds 0 finished workstations.
                    </p>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-inherit text-left text-xs">
                        <thead>
                            <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                                <th class="py-2 px-2.5">Component SKU</th>
                                <th class="py-2 px-2.5">Material Description</th>
                                <th class="py-2 px-2.5 text-right">BOM Qty / Unit</th>
                                <th class="py-2 px-2.5 text-right">10-Unit Gross Requirement</th>
                                <th class="py-2 px-2.5">Handling Method</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-inherit">
                            <tr>
                                <td class="py-2 px-2.5 font-mono font-bold text-indigo-400">RAW-TUB-50</td>
                                <td class="py-2 px-2.5">Square Steel Hollow Section 50x50x3mm</td>
                                <td class="py-2 px-2.5 text-right font-mono">12.0000 m</td>
                                <td class="py-2 px-2.5 text-right font-mono font-bold text-amber-400">120.00 m</td>
                                <td class="py-2 px-2.5 theme-muted">MRP Shortage &rarr; Vendor PO to Steel Suppliers</td>
                            </tr>
                            <tr>
                                <td class="py-2 px-2.5 font-mono font-bold text-indigo-400">RAW-PLY-25</td>
                                <td class="py-2 px-2.5">Birch Plywood Core Worktop 2000x800x25mm</td>
                                <td class="py-2 px-2.5 text-right font-mono">1.0000 pcs</td>
                                <td class="py-2 px-2.5 text-right font-mono font-bold text-amber-400">10.00 pcs</td>
                                <td class="py-2 px-2.5 theme-muted">MRP Shortage &rarr; Vendor PO & Intake</td>
                            </tr>
                            <tr>
                                <td class="py-2 px-2.5 font-mono font-bold text-indigo-400">RAW-CST-01</td>
                                <td class="py-2 px-2.5">Heavy Duty Locking Swivel Castors 150mm</td>
                                <td class="py-2 px-2.5 text-right font-mono">4.0000 pcs</td>
                                <td class="py-2 px-2.5 text-right font-mono font-bold text-amber-400">40.00 pcs</td>
                                <td class="py-2 px-2.5 theme-muted">Issued strictly against warehouse physical balance</td>
                            </tr>
                            <tr>
                                <td class="py-2 px-2.5 font-mono font-bold text-indigo-400">RAW-EPX-BLU</td>
                                <td class="py-2 px-2.5">Industrial Epoxy Paint (Sky Blue)</td>
                                <td class="py-2 px-2.5 text-right font-mono">1.5000 L</td>
                                <td class="py-2 px-2.5 text-right font-mono font-bold text-amber-400">15.00 L</td>
                                <td class="py-2 px-2.5 theme-muted">Finishing & Coating Routing Step</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 pt-2">
                    <div class="p-3 rounded border theme-card space-y-1">
                        <div class="font-bold text-emerald-400">Step A: Intake & PO</div>
                        <p class="theme-muted text-[11px]">
                            PO is pre-filled from MRP shortages. Vendor delivers goods &rarr; Warehouse inspects and logs Goods Receipt (GRN).
                        </p>
                    </div>
                    <div class="p-3 rounded border theme-card space-y-1">
                        <div class="font-bold text-indigo-400">Step B: Fabrication (MO)</div>
                        <p class="theme-muted text-[11px]">
                            Work Order is released. Raw materials are checked against on-hand stock and issued. Operations progress to 100% output.
                        </p>
                    </div>
                    <div class="p-3 rounded border theme-card space-y-1">
                        <div class="font-bold text-amber-400">Step C: Dispatch & Invoice</div>
                        <p class="theme-muted text-[11px]">
                            Sales order is fulfilled via Delivery Note. Commercial invoice is streamed with dynamic banking details for settlement.
                        </p>
                    </div>
                </div>
            </div>
        </x-card>

        {{-- Section 3: Status Cheat Sheet & Business Rules --}}
        <x-card title="3. Lifecycle Status Cheat Sheet & Strict Business Rules" subtitle="Core state transitions, operational prerequisites, and guard conditions">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                <div class="space-y-3">
                    <h3 class="font-bold text-[11px] uppercase tracking-wider text-indigo-400 border-b border-inherit pb-1">
                        Entity Status Transitions
                    </h3>
                    <div class="space-y-2">
                        <div class="p-2.5 rounded border theme-card space-y-1">
                            <div class="flex items-center justify-between">
                                <span class="font-bold">Sales Orders</span>
                                <span class="font-mono text-[10px] text-indigo-400">draft &rarr; confirmed &rarr; partially_delivered &rarr; delivered</span>
                            </div>
                            <p class="theme-muted text-[11px]">
                                Orders start in <span class="font-mono">draft</span>. Allocation checks warehouse stock. Only <span class="font-mono">confirmed</span> or <span class="font-mono">partially_delivered</span> orders can generate delivery dispatches.
                            </p>
                        </div>

                        <div class="p-2.5 rounded border theme-card space-y-1">
                            <div class="flex items-center justify-between">
                                <span class="font-bold">Purchase Orders</span>
                                <span class="font-mono text-[10px] text-indigo-400">draft &rarr; approved &rarr; partially_received &rarr; completed</span>
                            </div>
                            <p class="theme-muted text-[11px]">
                                POs must be <span class="font-mono">approved</span> before Goods Receipts can be processed. Completed orders cannot receive further goods.
                            </p>
                        </div>

                        <div class="p-2.5 rounded border theme-card space-y-1">
                            <div class="flex items-center justify-between">
                                <span class="font-bold">Manufacturing Orders</span>
                                <span class="font-mono text-[10px] text-indigo-400">planned &rarr; in_progress &rarr; completed &rarr; closed</span>
                            </div>
                            <p class="theme-muted text-[11px]">
                                Materials are issued upon transition to <span class="font-mono">in_progress</span>. Finished product stock is credited upon <span class="font-mono">completed</span>.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="space-y-3">
                    <h3 class="font-bold text-[11px] uppercase tracking-wider text-indigo-400 border-b border-inherit pb-1">
                        Immutability & Audit Safeguards
                    </h3>
                    <div class="space-y-2">
                        <div class="p-2.5 rounded border theme-card space-y-1">
                            <div class="font-bold text-amber-400">Double-Entry Stock Ledger Rule</div>
                            <p class="theme-muted text-[11px]">
                                Stock balances are computed strictly by aggregating immutable movements (<span class="font-mono text-emerald-400">in</span> vs <span class="font-mono text-rose-400">out</span>). No manual balance overwrites are allowed.
                            </p>
                        </div>

                        <div class="p-2.5 rounded border theme-card space-y-1">
                            <div class="font-bold text-emerald-400">Zero Negative Stock Policy</div>
                            <p class="theme-muted text-[11px]">
                                Outbound movements, production issues, and cycle count adjustments strictly validate against current physical on-hand stock, throwing exceptions if an operation would drive balances below zero.
                            </p>
                        </div>

                        <div class="p-2.5 rounded border theme-card space-y-1">
                            <div class="font-bold text-indigo-400">Dynamic Document Engine</div>
                            <p class="theme-muted text-[11px]">
                                All generated PDF documents (Invoices, Dispatch Notes, POs) dynamically reflect official corporate settings, bank remittance details, and tax rates configured under Admin Settings.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </x-card>

        {{-- Section 4: Warehouse Bin & Rack Coordinates: How to Assign and Find Inventory --}}
        <x-card title="4. Warehouse Bin & Rack Coordinates: How to Assign and Find Inventory" subtitle="3-level topological coordinate hierarchies, initial bin assignments, dock put-away, and pick-list routing">
            <div class="space-y-6 text-xs">
                {{-- Diagram Card --}}
                <div class="p-4 rounded-xl border theme-card bg-slate-950/40 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-indigo-400">Warehouse Storage Coordinate Topology</span>
                        <span class="text-[10px] font-mono theme-muted">Hierarchy: Facility &rarr; Aisle &rarr; Rack &rarr; Shelf &rarr; Bin</span>
                    </div>

                    {{-- Topological Visual Diagram (SVG / Visual Boxes) --}}
                    <div class="bg-black/30 p-4 rounded-lg border border-inherit font-mono text-[11px] overflow-x-auto">
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-3 text-center">
                            {{-- Step 1: Warehouse Level --}}
                            <div class="p-3 rounded border border-indigo-500/40 bg-indigo-500/5">
                                <div class="text-[10px] uppercase font-bold text-indigo-400">1. Facility Level</div>
                                <div class="text-sm font-bold mt-1 text-slate-100">WH-RAW-01</div>
                                <div class="text-[10px] theme-muted mt-1">Raw Materials Hub</div>
                            </div>

                            {{-- Step 2: Aisle Level --}}
                            <div class="p-3 rounded border border-blue-500/40 bg-blue-500/5">
                                <div class="text-[10px] uppercase font-bold text-blue-400">2. Aisle / Zone</div>
                                <div class="text-sm font-bold mt-1 text-slate-100">Aisle 01 (A01)</div>
                                <div class="text-[10px] theme-muted mt-1">Structural Plate Bay</div>
                            </div>

                            {{-- Step 3: Rack & Shelf Level --}}
                            <div class="p-3 rounded border border-amber-500/40 bg-amber-500/5">
                                <div class="text-[10px] uppercase font-bold text-amber-400">3. Rack & Shelf</div>
                                <div class="text-sm font-bold mt-1 text-slate-100">Rack 01 / Shelf 2</div>
                                <div class="text-[10px] theme-muted mt-1">R01-S2 (Elevation)</div>
                            </div>

                            {{-- Step 4: Specific Bin --}}
                            <div class="p-3 rounded border border-emerald-500/40 bg-emerald-500/5">
                                <div class="text-[10px] uppercase font-bold text-emerald-400">4. Exact Pick Bin</div>
                                <div class="text-sm font-bold mt-1 text-emerald-400">FG01-R01-S1-B01</div>
                                <div class="text-[10px] theme-muted mt-1">Target Pick-List Unit</div>
                            </div>
                        </div>

                        {{-- Coordinate Anatomy Callout --}}
                        <div class="mt-4 p-3 rounded-md bg-slate-900 border border-slate-700/60 font-sans">
                            <div class="text-[11px] font-bold text-indigo-400 mb-1">How to Read Coordinate Codes:</div>
                            <div class="font-mono text-xs flex flex-wrap items-center gap-2 text-slate-200">
                                <span class="px-2 py-0.5 rounded bg-indigo-950 border border-indigo-700 text-indigo-300 font-bold">FG01</span>
                                <span class="text-slate-500">&rarr;</span>
                                <span class="px-2 py-0.5 rounded bg-blue-950 border border-blue-700 text-blue-300 font-bold">R01</span>
                                <span class="text-slate-500">&rarr;</span>
                                <span class="px-2 py-0.5 rounded bg-amber-950 border border-amber-700 text-amber-300 font-bold">S1</span>
                                <span class="text-slate-500">&rarr;</span>
                                <span class="px-2 py-0.5 rounded bg-emerald-950 border border-emerald-700 text-emerald-300 font-bold">B01</span>
                                <span class="theme-muted text-[11px] ml-2 font-sans">= Finished Goods Aisle 01, Rack 01, Shelf 01, Bin 01</span>
                            </div>
                        </div>

                        {{-- ASCII Topology Schema --}}
                        <pre class="mt-3 text-[10.5px] leading-relaxed text-slate-400 overflow-x-auto">
+------------------------------------------------------------------------------------------------+
|  WAREHOUSE FACILITY (WH-FG-01: Finished Goods Distribution Center)                             |
|                                                                                                |
|   [AISLE FG01] Heavy Modular Enclosures                     [AISLE FG02] Assembled Units       |
|    +-- Rack R01 (Bay A)                                      +-- Rack R01 (Bay B)              |
|    |    +-- Shelf S1 (Ground Tier)                           |    +-- Shelf S1 (Ground Tier)   |
|    |    |    +-- Bin B01: FG01-R01-S1-B01 (CAB-IND-01: 28pcs)|    |    +-- Bin B01: FG02-R01-S1-B01
|    |    |    +-- Bin B02: FG01-R01-S1-B02 (Overflow)         |    |    +-- Bin B02: FG02-R01-S1-B02
|    |    +-- Shelf S2 (Mid Tier)                              |    +-- Shelf S2 (Mid Tier)      |
|    |         +-- Bin B01: FG01-R01-S2-B01                    |         +-- Bin B01: FG02-R01-S2-B01
|    +-- Rack R02 (Bay B)                                      +-- [DOCK-OUT-01] Dispatch Bay    |
+------------------------------------------------------------------------------------------------+
                        </pre>
                    </div>
                </div>

                {{-- Operational Procedures Grid --}}
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    {{-- Procedure 1 --}}
                    <div class="p-3.5 rounded-lg border theme-card space-y-2">
                        <div class="flex items-center gap-2">
                            <span class="w-6 h-6 rounded-full bg-indigo-600 text-white font-mono font-bold text-xs flex items-center justify-center shrink-0">1</span>
                            <span class="font-bold text-xs text-slate-100">Initial Bin Assignment via Adjust Stock</span>
                        </div>
                        <p class="theme-muted text-[11px] leading-snug">
                            To assign initial inventory or reconcile physical cycle counts into specific bins, click <span class="font-mono text-indigo-400">[Adjust Stock in this Facility]</span> on the warehouse view. Select the target product and choose the <span class="font-mono text-indigo-400">Target Storage Bin / Rack</span> from the dropdown to post directly into that coordinate.
                        </p>
                        <div class="text-[10px] font-mono text-indigo-400">[Adjust Stock] &rarr; Choose Bin &rarr; Post Ledger</div>
                    </div>

                    {{-- Procedure 2 --}}
                    <div class="p-3.5 rounded-lg border theme-card space-y-2">
                        <div class="flex items-center gap-2">
                            <span class="w-6 h-6 rounded-full bg-emerald-600 text-white font-mono font-bold text-xs flex items-center justify-center shrink-0">2</span>
                            <span class="font-bold text-xs text-slate-100">Dock Put-Away on Goods Receipt (GRN)</span>
                        </div>
                        <p class="theme-muted text-[11px] leading-snug">
                            During dock intake on <span class="font-mono text-emerald-400">Goods Receipt (GRN)</span>, receiving clerks assign destination storage coordinates in the <span class="font-mono text-emerald-400">DESTINATION BIN / RACK</span> column. The system records the location ID with the movement, immediately updating the coordinate's stored unit balance.
                        </p>
                        <div class="text-[10px] font-mono text-emerald-400">PO Intake &rarr; Assign Bin &rarr; Dock Put-Away</div>
                    </div>

                    {{-- Procedure 3 --}}
                    <div class="p-3.5 rounded-lg border theme-card space-y-2">
                        <div class="flex items-center gap-2">
                            <span class="w-6 h-6 rounded-full bg-blue-600 text-white font-mono font-bold text-xs flex items-center justify-center shrink-0">3</span>
                            <span class="font-bold text-xs text-slate-100">Automatic Routing & Pick-List Execution</span>
                        </div>
                        <p class="theme-muted text-[11px] leading-snug">
                            Sales delivery notes automatically allocate on-hand stock from the best available bin in the source facility. Dispatch staff click <span class="font-mono text-blue-400">[Print Warehouse Pick-List]</span> to print a sequential S-Shape walking route ordered by coordinate code, preventing backtracking across aisles.
                        </p>
                        <div class="text-[10px] font-mono text-blue-400">Delivery Dispatch &rarr; Auto Bin &rarr; S-Shape Route</div>
                    </div>
                </div>

                {{-- Internal Relocation Highlight --}}
                <div class="p-3 rounded-lg border border-indigo-500/30 bg-indigo-500/5 flex items-start gap-3">
                    <div class="p-1.5 rounded bg-indigo-600 text-white shrink-0 mt-0.5">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                        </svg>
                    </div>
                    <div class="space-y-0.5">
                        <h4 class="font-bold text-xs text-slate-100">Internal Bin-to-Bin Relocation Cockpit</h4>
                        <p class="theme-muted text-[11px]">
                            When re-slotting inventory or replenishing forward pick-faces from overflow pallet storage, staff use <span class="font-mono text-indigo-400">/inventory/transfers</span> to execute double-entry relocations. The source bin is decremented, the destination bin is incremented, and total facility inventory remains perfectly balanced.
                        </p>
                    </div>
                </div>
            </div>
        </x-card>
    </div>
</x-layouts.app>
