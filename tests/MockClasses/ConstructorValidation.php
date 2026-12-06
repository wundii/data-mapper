<?php

declare(strict_types=1);

namespace MockClasses;

use InvalidArgumentException;

final class ConstructorValidation
{
    public string $name;

    public function __construct(
        public int $id,
        public ?string $note,
        string $name = 'default',
    ) {
        if ($id < 0) {
            throw new InvalidArgumentException('The id must not be negative');
        }

        $this->name = strtoupper($name);
    }
}
