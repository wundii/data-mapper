<?php

declare(strict_types=1);

namespace MockClasses\ObjectSource;

use MockClasses\Order\Status;

final class Shipment
{
    /**
     * @param Parcel[] $parcels
     */
    public function __construct(
        public string $number,
        public ?Address $address = null,
        public array $parcels = [],
        public ?Status $status = null,
    ) {
    }
}
