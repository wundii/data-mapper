<?php

declare(strict_types=1);

namespace MockClasses;

final class ReadonlyProperties
{
    public readonly string $name;

    public function __construct(
        public readonly int $id,
        public readonly ?ReadonlyClass $sub = null,
    ) {
    }
}
