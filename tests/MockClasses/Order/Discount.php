<?php

declare(strict_types=1);

namespace MockClasses\Order;

use InvalidArgumentException;

final class Discount
{
    private int $percent = 0;

    private ?self $fallback = null;

    public function getPercent(): int
    {
        return $this->percent;
    }

    public function setPercent(int $percent): void
    {
        if ($percent > 100) {
            throw new InvalidArgumentException('A discount of more than 100 percent is not possible');
        }

        $this->percent = $percent;
    }

    public function getFallback(): ?self
    {
        return $this->fallback;
    }

    public function setFallback(?self $fallback): void
    {
        $this->fallback = $fallback;
    }
}
