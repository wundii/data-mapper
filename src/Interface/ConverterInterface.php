<?php

declare(strict_types=1);

namespace Wundii\DataMapper\Interface;

interface ConverterInterface
{
    /**
     * @param mixed $value // the value of the source, never null or an empty string for a nullable target
     * @param ?string $targetType // the class of the target, if the target has one, the class map is already applied
     */
    public function convert(mixed $value, ConverterAttributeInterface $converterAttribute, ?string $targetType): mixed;
}
