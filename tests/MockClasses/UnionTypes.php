<?php

declare(strict_types=1);

namespace MockClasses;

use MockClasses\Order\Customer;
use MockClasses\Order\Item;
use MockClasses\Order\Status;

final class UnionTypes
{
    public int|string $intString = 0;

    public int|float $intFloat = 0;

    public int|float|null $nullable = null;

    public bool|int $boolInt = false;

    public string|Customer $stringObject = '';

    public string|Status $stringEnum = '';

    /**
     * @var Item[]|string
     */
    public array|string $arrayString = '';

    public TestEnum|null $unitEnum = null;

    public ?TestIntEnum $intEnum = null;

    public ?TestNumericStringEnum $numericStringEnum = null;

    /**
     * @var list<Item>
     */
    public array $list = [];

    /**
     * @var array<string, Item> the items by sku
     */
    public array $map = [];

    /**
     * @var non-empty-list<int>|null
     */
    public ?array $ints = null;

    /**
     * @var iterable<Status>
     */
    public iterable $enums = [];
}
