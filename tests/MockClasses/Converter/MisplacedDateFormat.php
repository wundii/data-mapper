<?php

declare(strict_types=1);

namespace MockClasses\Converter;

use MockClasses\Order\Customer;
use Wundii\DataMapper\Attribute\DateTimeFormat;

final class MisplacedDateFormat
{
    #[DateTimeFormat('d.m.Y')]
    public ?Customer $customer = null;
}
