<?php

declare(strict_types=1);

namespace MockClasses\Order;

use DateTimeImmutable;

final class Reminder
{
    public null|int|DateTimeImmutable $dueAt = null;

    /**
     * @param Item[] $items
     */
    public function __construct(
        public array $items = [],
    ) {
    }
}
