<?php

declare(strict_types=1);

namespace MockClasses\Converter;

use InvalidArgumentException;
use Wundii\DataMapper\Interface\ConverterAttributeInterface;
use Wundii\DataMapper\Interface\ConverterInterface;

final class PositionConverter implements ConverterInterface
{
    public function convert(mixed $value, ConverterAttributeInterface $converterAttribute, ?string $targetType): string
    {
        if (! is_array($value) || ! isset($value['lat'], $value['lng'])) {
            throw new InvalidArgumentException('A position requires lat and lng');
        }

        return $value['lat'] . ',' . $value['lng'];
    }
}
