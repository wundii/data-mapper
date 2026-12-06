<?php

declare(strict_types=1);

namespace MockClasses\Converter;

final class InvoiceSource
{
    public function __construct(
        public string $date,
        public string $cents,
        public ?string $paidAt = null,
    ) {
    }
}
