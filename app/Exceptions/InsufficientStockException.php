<?php

namespace App\Exceptions;

use RuntimeException;

class InsufficientStockException extends RuntimeException
{
    public function __construct(
        string $sku,
        float $requested,
        float $available
    ) {
        parent::__construct(
            "Insufficient stock for SKU [{$sku}]. Requested: {$requested}, Available usable: {$available}."
        );
    }
}
