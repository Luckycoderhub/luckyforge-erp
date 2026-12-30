<?php

namespace App\Enums;

enum StockMovementType: string
{
    case INITIAL_STOCK = 'initial_stock';
    case PURCHASE_RECEIPT = 'purchase_receipt';
    case MANUFACTURING_ISSUE = 'manufacturing_issue';
    case MANUFACTURING_RECEIPT = 'manufacturing_receipt';
    case SALES_DELIVERY = 'sales_delivery';
    case ADJUSTMENT = 'adjustment';
    case ADJUSTMENT_IN = 'adjustment_in';
    case ADJUSTMENT_OUT = 'adjustment_out';
    case TRANSFER_IN = 'transfer_in';
    case TRANSFER_OUT = 'transfer_out';
    case CUSTOMER_RETURN = 'customer_return';

    public function label(): string
    {
        return match ($this) {
            self::INITIAL_STOCK => 'Initial Stock Intake',
            self::PURCHASE_RECEIPT => 'Purchase Receipt (GRN)',
            self::MANUFACTURING_ISSUE => 'Manufacturing WIP Issue',
            self::MANUFACTURING_RECEIPT => 'Finished Goods Output',
            self::SALES_DELIVERY => 'Sales Order Dispatch',
            self::ADJUSTMENT => 'Stock Adjustment',
            self::ADJUSTMENT_IN => 'Cycle Count Surplus (+)',
            self::ADJUSTMENT_OUT => 'Cycle Count Deficit / Scrap (-)',
            self::TRANSFER_IN => 'Transfer Inbound (+)',
            self::TRANSFER_OUT => 'Transfer Outbound (-)',
            self::CUSTOMER_RETURN => 'Customer Sales Return (+)',
        };
    }
}