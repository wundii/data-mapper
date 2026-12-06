<?php

declare(strict_types=1);

namespace MockClasses\ObjectSource;

final class CustomerCollection
{
    /**
     * @param array<int|string, array<string, mixed>> $customers
     */
    public function __construct(
        private array $customers,
    ) {
    }

    /**
     * @return array<int|string, array<string, mixed>>
     */
    public function toArray(): array
    {
        return $this->customers;
    }
}
