<?php

declare(strict_types=1);

namespace MockClasses\Converter;

use InvalidArgumentException;
use Wundii\DataMapper\Interface\ConverterAttributeInterface;
use Wundii\DataMapper\Interface\ConverterInterface;

final class SeparatedConverter implements ConverterInterface
{
    /**
     * @return string[]
     */
    public function convert(mixed $value, ConverterAttributeInterface $converterAttribute, ?string $targetType): array
    {
        if (! $converterAttribute instanceof Separated || ! is_string($value)) {
            throw new InvalidArgumentException('A separated string is required');
        }

        return explode($converterAttribute->separator, $value);
    }
}
