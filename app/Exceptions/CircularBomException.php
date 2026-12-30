<?php

namespace App\Exceptions;

use DomainException;

class CircularBomException extends DomainException
{
    public function __construct(string $parentSku, string $componentSku)
    {
        parent::__construct(
            "Circular BOM reference detected: Component [{$componentSku}] directly or indirectly depends on [{$parentSku}]."
        );
    }
}
