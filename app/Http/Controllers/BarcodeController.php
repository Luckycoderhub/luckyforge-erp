<?php

namespace App\Http\Controllers;

use App\Models\CompanySetting;
use App\Models\DeliveryNote;
use App\Models\GoodsReceipt;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Warehouse;
use App\Services\BarcodeService;
use App\Services\InventoryService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BarcodeController extends Controller
{
    public function __construct(
        protected BarcodeService $barcodeService,
        protected InventoryService $inventoryService
    ) {}

    /**
     * Display the scanner cockpit view.
     */
    public function scanner(): View
    {
        return view('inventory.barcode.scanner');
    }

    /**
     * Fast AJAX lookup resolver for scanned barcodes.
     */
    public function lookup(Request $request): JsonResponse
    {
        $code = trim($request->query('code', ''));

        if ($code === '') {
            return response()->json(['found' => false, 'message' => 'No barcode provided.'], 400);
        }

        $currency = CompanySetting::getSettings()->currency_symbol ?? '$';

        // 1. Check Product by SKU
        $product = Product::with('unitOfMeasure')->where('sku', $code)->first();
        if ($product) {
            $warehouses = Warehouse::where('is_active', true)->get();
            $stocks = [];

            foreach ($warehouses as $wh) {
                $onHand = $this->inventoryService->getOnHandQuantity($product, $wh);
                $available = $this->inventoryService->getAvailableQuantity($product, $wh);

                if ($onHand > 0 || $available > 0) {
                    $stocks[] = [
                        'warehouse' => $wh->name,
                        'code' => $wh->code,
                        'on_hand' => $onHand,
                        'available' => $available,
                        'uom' => $product->unitOfMeasure->symbol,
                    ];
                }
            }

            return response()->json([
                'found' => true,
                'type' => 'product',
                'title' => $product->name,
                'subtitle' => "SKU: {$product->sku} ({$product->type->label()})",
                'cost' => $currency . number_format((float) $product->standard_cost, 2),
                'price' => $currency . number_format((float) $product->selling_price, 2),
                'stocks' => $stocks,
                'action_url' => route('master-data.products.edit', $product->id),
                'action_label' => 'View Product Master →',
            ]);
        }

        // 2. Check Purchase Order
        $po = PurchaseOrder::with('supplier')->where('po_number', $code)->first();
        if ($po) {
            return response()->json([
                'found' => true,
                'type' => 'purchase_order',
                'title' => "Purchase Order: {$po->po_number}",
                'subtitle' => "Supplier: {$po->supplier->name} | Status: {$po->status->label()}",
                'amount' => $currency . number_format((float) $po->total_amount, 2),
                'action_url' => route('purchasing.orders.show', $po->id),
                'action_label' => 'Open Purchase Order →',
            ]);
        }

        // 3. Check Goods Receipt (GRN)
        $grn = GoodsReceipt::with(['purchaseOrder.supplier', 'warehouse'])->where('grn_number', $code)->first();
        if ($grn) {
            return response()->json([
                'found' => true,
                'type' => 'goods_receipt',
                'title' => "Goods Receipt: {$grn->grn_number}",
                'subtitle' => "Warehouse: {$grn->warehouse->code} | Status: {$grn->status}",
                'action_url' => route('purchasing.receipts.show', $grn->id),
                'action_label' => 'Open Goods Receipt →',
            ]);
        }

        // 4. Check Delivery Note
        $dn = DeliveryNote::with(['salesOrder.customer', 'warehouse'])->where('delivery_number', $code)->first();
        if ($dn) {
            return response()->json([
                'found' => true,
                'type' => 'delivery_note',
                'title' => "Delivery Note: {$dn->delivery_number}",
                'subtitle' => "Customer: {$dn->salesOrder->customer->name} | Carrier: " . ($dn->shipping_carrier ?? 'Direct'),
                'action_url' => route('sales.deliveries.show', $dn->id),
                'action_label' => 'Open Delivery Note →',
            ]);
        }

        return response()->json([
            'found' => false,
            'message' => "No system entity matched barcode [{$code}].",
        ], 404);
    }

    /**
     * Render a standard printable thermal label for a product.
     */
    public function printProductLabel(int $id): View
    {
        $product = Product::with('unitOfMeasure')->findOrFail($id);
        $barcodeSvg = $this->barcodeService->generateCode128Svg($product->sku, 2, 45);
        $qrCodeUrl = $this->barcodeService->generateQrCodeUrl($product->sku, 90);

        return view('inventory.barcode.label', compact('product', 'barcodeSvg', 'qrCodeUrl'));
    }
}