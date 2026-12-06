<?php

declare(strict_types=1);

namespace Wundii\DataMapper\Attribute;

use Attribute;
use Override;
use Wundii\DataMapper\Interface\ConverterAttributeInterface;
use Wundii\DataMapper\Interface\ConverterInterface;

#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_METHOD | Attribute::TARGET_PARAMETER)]
final readonly class Converter implements ConverterAttributeInterface
{
    /**
     * @param class-string<ConverterInterface> $converter
     */
    public function __construct(
        private string $converter,
    ) {
    }

    #[Override]
    public function getConverter(): string
    {
        return $this->converter;
    }
}
