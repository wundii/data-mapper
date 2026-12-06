<?php

declare(strict_types=1);

namespace MockClasses\ObjectSource;

use MockClasses\Order\Status;

final class ShipmentExport
{
    public string $number = '';

    public ?AddressExport $address = null;

    /**
     * @var ParcelExport[]
     */
    public array $parcels = [];

    public ?Status $status = null;
}
