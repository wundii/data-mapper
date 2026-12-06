<?php

declare(strict_types=1);

namespace MockClasses\ObjectSource;

final class Parcel
{
    public function __construct(
        public string $weight,
    ) {
    }
}
