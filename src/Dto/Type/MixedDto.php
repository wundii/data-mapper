<?php

declare(strict_types=1);

namespace Wundii\DataMapper\Dto\Type;

use Override;
use Wundii\DataMapper\Interface\ValueDtoInterface;

final readonly class MixedDto implements ValueDtoInterface
{
    public function __construct(
        private mixed $value,
        private ?string $destination = null,
    ) {
    }

    #[Override]
    public function __toString(): string
    {
        return get_debug_type($this->value);
    }

    #[Override]
    public function getDestination(): ?string
    {
        return $this->destination;
    }

    #[Override]
    public function getValue(): mixed
    {
        return $this->value;
    }
}
