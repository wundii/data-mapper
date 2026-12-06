<?php

declare(strict_types=1);

namespace Wundii\DataMapper\Resolver;

use Throwable;
use Wundii\DataMapper\Exception\DataMapperException;
use Wundii\DataMapper\Interface\ConverterAttributeInterface;
use Wundii\DataMapper\Interface\ConverterInterface;
use Wundii\DataMapper\Interface\DataConfigInterface;
use Wundii\DataMapper\Interface\ElementDtoInterface;

final class ConverterResolver
{
    /**
     * @var array<class-string<ConverterInterface>, ConverterInterface>
     */
    private array $converters = [];

    /**
     * @throws DataMapperException
     */
    public function convert(
        DataConfigInterface $dataConfig,
        ElementDtoInterface $elementDto,
        ConverterAttributeInterface $converterAttribute,
        mixed $value,
    ): mixed {
        $targetType = $elementDto->getTargetType();
        if ($targetType !== null) {
            $targetType = $dataConfig->mapClassName($targetType);
        }

        try {
            return $this->converter($converterAttribute->getConverter())->convert($value, $converterAttribute, $targetType);
        } catch (Throwable $throwable) {
            throw DataMapperException::fromThrowable('Could not convert the value for the target ' . $elementDto->getName(), $throwable);
        }
    }

    /**
     * @param class-string<ConverterInterface> $converter
     */
    private function converter(string $converter): ConverterInterface
    {
        return $this->converters[$converter] ??= new $converter();
    }
}
