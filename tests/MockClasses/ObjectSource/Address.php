<?php

declare(strict_types=1);

namespace MockClasses\ObjectSource;

final class Address
{
    public function __construct(
        public string $city,
        public string $zip,
    ) {
    }
}
