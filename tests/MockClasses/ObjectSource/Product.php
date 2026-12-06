<?php

declare(strict_types=1);

namespace MockClasses\ObjectSource;

final class Product extends BaseProduct
{
    public function __construct(
        public string $name,
        private float $netPrice,
    ) {
    }

    public function getGrossPrice(): float
    {
        return round($this->netPrice * 1.19, 2);
    }
}
