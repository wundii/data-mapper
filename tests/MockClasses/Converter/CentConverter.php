<?php

declare(strict_types=1);

namespace MockClasses\Converter;

use InvalidArgumentException;
use Wundii\DataMapper\Interface\ConverterAttributeInterface;
use Wundii\DataMapper\Interface\ConverterInterface;

final class CentConverter implements ConverterInterface
{
    public function convert(mixed $value, ConverterAttributeInterface $converterAttribute, ?string $targetType): int
    {
        if (! is_string($value) || preg_match('/^(\d+),(\d{2}) €$/', $value, $matches) !== 1) {
            throw new InvalidArgumentException('The price must have the format "0,00 €"');
        }

        return (int) $matches[1] * 100 + (int) $matches[2];
    }
}
