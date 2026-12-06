<?php

declare(strict_types=1);

namespace MockClasses\Converter;

use Attribute;
use Wundii\DataMapper\Interface\ConverterAttributeInterface;

#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class Separated implements ConverterAttributeInterface
{
    /**
     * @param non-empty-string $separator
     */
    public function __construct(
        public string $separator,
    ) {
    }

    public function getConverter(): string
    {
        return SeparatedConverter::class;
    }
}
