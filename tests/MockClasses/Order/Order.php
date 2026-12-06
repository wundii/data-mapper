<?php

declare(strict_types=1);

namespace MockClasses\Order;

use DateTimeImmutable;

final class Order
{
    public int $id = 0;

    public ?Customer $customer = null;

    /**
     * @var Item[]
     */
    public array $items = [];

    public ?DateTimeImmutable $date = null;

    public ?Status $status = null;
}
