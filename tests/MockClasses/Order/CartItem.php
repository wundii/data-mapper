<?php

declare(strict_types=1);

namespace MockClasses\Order;

final class CartItem
{
    private string $sku = '';

    public function getSku(): string
    {
        return $this->sku;
    }

    public function setSku(string $sku): void
    {
        $this->sku = $sku;
    }
}
