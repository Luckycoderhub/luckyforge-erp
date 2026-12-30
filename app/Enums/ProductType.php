<?php

namespace App\Enums;

enum ProductType: string
{
    case FINISHED_GOODS = 'finished_goods';
    case RAW_MATERIAL = 'raw_material';
    case SUBASSEMBLY = 'subassembly';
    case CONSUMABLE = 'consumable';
    case SERVICES = 'services';

    public function label(): string
    {
        return match ($this) {
            self::FINISHED_GOODS => 'Finished Goods',
            self::RAW_MATERIAL => 'Raw Material',
            self::SUBASSEMBLY => 'Subassembly',
            self::CONSUMABLE => 'Consumable',
            self::SERVICES => 'Services',
        };
    }

    public function isStockable(): bool
    {
        return true;
    }
}
