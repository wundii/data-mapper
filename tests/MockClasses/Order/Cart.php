<?php

declare(strict_types=1);

namespace MockClasses\Order;

final class Cart
{
    /**
     * @var CartItem[]
     */
    private array $items = [];

    /**
     * @return CartItem[]
     */
    public function getItems(): array
    {
        return $this->items;
    }

    /**
     * @param CartItem[] $items
     */
    public function setItems(null|array|CartItem $items): void
    {
        if ($items === null) {
            return;
        }

        $this->items = array_merge($this->items, is_array($items) ? $items : [$items]);
    }
}
