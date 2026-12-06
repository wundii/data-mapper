<?php

declare(strict_types=1);

namespace Wundii\DataMapper\SourceData;

use DateTimeInterface;
use DateTimeZone;
use Override;
use ReflectionException;
use Throwable;
use Wundii\DataMapper\Dto\Type\ArrayDto;
use Wundii\DataMapper\Dto\Type\BoolDto;
use Wundii\DataMapper\Dto\Type\FloatDto;
use Wundii\DataMapper\Dto\Type\IntDto;
use Wundii\DataMapper\Dto\Type\NullDto;
use Wundii\DataMapper\Dto\Type\ObjectDto;
use Wundii\DataMapper\Dto\Type\StringDto;
use Wundii\DataMapper\Enum\DataTypeEnum;
use Wundii\DataMapper\Enum\SourceTypeEnum;
use Wundii\DataMapper\Exception\DataMapperException;
use Wundii\DataMapper\Interface\ConverterAttributeInterface;
use Wundii\DataMapper\Interface\DataConfigInterface;
use Wundii\DataMapper\Interface\ElementDtoInterface;
use Wundii\DataMapper\Interface\ObjectDtoInterface;
use Wundii\DataMapper\Resolver\DtoObjectResolver;

/**
 * @template T of object
 * @extends AbstractSourceData<T>
 */
final class ArraySourceData extends AbstractSourceData
{
    public const SOURCE_TYPE = SourceTypeEnum::ARRAY;

    /**
     * @param array<int|string, mixed> $array
     * @throws DataMapperException|ReflectionException
     */
    public function elementArray(
        DataConfigInterface $dataConfig,
        array $array,
        null|string $type,
        null|string $destination = null,
    ): ArrayDto {
        $dataList = [];
        $dataType = DataTypeEnum::fromString($type);
        if (class_exists((string) $type)) {
            $dataType = DataTypeEnum::OBJECT;
        }

        if (! $dataType instanceof DataTypeEnum) {

            throw DataMapperException::error(sprintf('Element array invalid element data type %s for the target %s', $type, $destination));
        }

        foreach ($array as $arrayKey => $arrayValue) {
            $name = (string) $arrayKey;
            $value = $arrayValue;

            $elementDataType = $dataType === DataTypeEnum::NULL
                ? $this->detectDataType($value)
                : $dataType;

            try {
                $data = match ($elementDataType) {
                    DataTypeEnum::NULL => new NullDto($name),
                    DataTypeEnum::BOOLEAN => is_bool($value) ? new BoolDto($value, $name) : $this->valueDtoFactory->bool($this->boolValue($value, $name), $name),
                    DataTypeEnum::INTEGER => is_int($value) ? new IntDto($value, $name) : $this->valueDtoFactory->int($this->intValue($value, $name), $name),
                    DataTypeEnum::FLOAT => is_float($value) ? new FloatDto($value, $name) : $this->valueDtoFactory->float($this->floatValue($value, $name), $name),
                    /** @phpstan-ignore-next-line argument.type */
                    DataTypeEnum::OBJECT => $this->elementObject($dataConfig, $value, $type, $name),
                    DataTypeEnum::ARRAY => $this->elementArray($dataConfig, (array) $value, null, $name),
                    DataTypeEnum::STRING => new StringDto(is_string($value) ? $value : $this->stringValue($value, $name), $name),
                    DataTypeEnum::UNION => throw DataMapperException::error('Element array invalid element data type for the target ' . $name),
                };
            } catch (DataMapperException $dataMapperException) {
                throw $dataMapperException->prependPath($arrayKey);
            }

            if ($data === null) {
                continue;
            }

            $dataList[$arrayKey] = $data;
        }

        return new ArrayDto($dataList, $destination);
    }

    /**
     * @param array<int|string, mixed>|int|string|null $array
     * @param class-string<T>|T|null $objectOrClass
     * @throws DataMapperException|ReflectionException
     */
    public function elementObject(
        DataConfigInterface $dataConfig,
        array|string|int|null $array,
        null|string|object $objectOrClass,
        null|string $destination = null,
    ): ?ObjectDtoInterface {
        $dataList = [];

        if (is_string($objectOrClass)) {
            $objectOrClass = $dataConfig->mapClassName($objectOrClass);
        }

        if (! is_array($array)) {
            if ($destination === null) {
                return null;
            }

            $array = (array) $array;
            $value = array_shift($array);

            $dataList[] = new StringDto((string) $value, $destination);

            return new ObjectDto($objectOrClass ?: '', $dataList, $destination, true);
        }

        if (
            array_key_exists('date', $array)
            && is_string($objectOrClass)
            && is_a($objectOrClass, DateTimeInterface::class, true)
        ) {
            try {
                $timezone = is_string($array['timezone'] ?? null)
                    ? new DateTimeZone($array['timezone'])
                    : null;
                $instance = new $objectOrClass($array['date'], $timezone);
            } catch (Throwable $throwable) {
                throw DataMapperException::fromThrowable('Could not create an instance of ' . $objectOrClass, $throwable);
            }

            return new ObjectDto($instance, [], $destination);
        }

        /** @phpstan-ignore-next-line  */
        $reflectionObjectDto = $this->resolveObjectDto($objectOrClass ?: '');
        $approach = $dataConfig->getApproach();

        foreach ($array as $arrayKey => $arrayValue) {
            $arrayKey = (string) $arrayKey;
            $value = $arrayValue;

            $elementDto = $reflectionObjectDto->findElementDto($approach, $arrayKey);
            if (! $elementDto instanceof ElementDtoInterface) {
                continue;
            }

            $name = $elementDto->getName();
            $dataType = $elementDto->getDataType();
            $targetType = $elementDto->getTargetType();

            if ($elementDto->isNullable() && ($value === null || $value === '')) {
                $dataType = DataTypeEnum::NULL;
            }

            $converterAttribute = $elementDto->getConverterAttribute();
            if (
                $converterAttribute instanceof ConverterAttributeInterface
                && ($dataType !== DataTypeEnum::NULL || ! $elementDto->isNullable())
            ) {
                $dataList[] = $this->convertValue($dataConfig, $elementDto, $converterAttribute, $arrayValue, $arrayKey);
                continue;
            }

            if ($dataType === DataTypeEnum::UNION) {
                [$dataType, $targetType] = $this->resolveUnionType($elementDto, $arrayValue, is_array($arrayValue), $arrayKey);
            }

            /** a value which already has the native type of the target needs no validation */
            try {
                $data = match ($dataType) {
                    DataTypeEnum::NULL => new NullDto($name),
                    DataTypeEnum::INTEGER => is_int($value) ? new IntDto($value, $name) : $this->valueDtoFactory->int($this->intValue($value, $name), $name),
                    DataTypeEnum::FLOAT => is_float($value) ? new FloatDto($value, $name) : $this->valueDtoFactory->float($this->floatValue($value, $name), $name),
                    DataTypeEnum::BOOLEAN => is_bool($value) ? new BoolDto($value, $name) : $this->valueDtoFactory->bool($this->boolValue($value, $name), $name),
                    DataTypeEnum::ARRAY => $this->elementArray($dataConfig, (array) $arrayValue, $targetType, $name),
                    /** @phpstan-ignore-next-line argument.type */
                    DataTypeEnum::OBJECT => $this->elementObject($dataConfig, $arrayValue, $targetType, $name),
                    DataTypeEnum::STRING => new StringDto(is_string($value) ? $value : $this->stringValue($value, $name), $name),
                    default => throw DataMapperException::error('Element object invalid element data type for the target ' . $name),
                };
            } catch (DataMapperException $dataMapperException) {
                throw $dataMapperException->prependPath($arrayKey);
            }

            if ($data === null) {
                continue;
            }

            $dataList[] = $data;
        }

        return new ObjectDto($objectOrClass ?: '', $dataList, $destination);
    }

    /**
     * @return T
     * @throws DataMapperException|ReflectionException
     */
    #[Override]
    public function resolve(?SourceTypeEnum $sourceTypeEnum = null): object
    {
        $dtoObjectResolver = new DtoObjectResolver();
        $sourceTypeEnum ??= self::SOURCE_TYPE;
        $array = $this->rootElement($sourceTypeEnum);

        /** @phpstan-ignore argument.type */
        $object = $this->resolveObject($dtoObjectResolver, $array);
        if ($object instanceof $this->objectOrClass) {
            /** @var T $object */
            return $object;
        }

        if ($this->forceInstance) {
            $object = $dtoObjectResolver->createInstance($this->dataConfig, new ObjectDto($this->objectOrClass, []));
            if ($object instanceof $this->objectOrClass) {
                /** @var T $object */
                return $object;
            }
        }

        throw DataMapperException::error(sprintf('Invalid object from %sResolver, could not create an instance of %s', $sourceTypeEnum->value, $this->className()));
    }

    /**
     * @return array<int|string, T>
     * @throws DataMapperException|ReflectionException
     */
    #[Override]
    public function resolveList(?SourceTypeEnum $sourceTypeEnum = null): array
    {
        $dtoObjectResolver = new DtoObjectResolver();
        $sourceTypeEnum ??= self::SOURCE_TYPE;
        $array = $this->rootElement($sourceTypeEnum);

        $objects = [];
        foreach ($array as $key => $child) {
            try {
                $object = is_array($child)
                    /** @phpstan-ignore argument.type */
                    ? $this->resolveObject($dtoObjectResolver, $child)
                    : null;
            } catch (DataMapperException $dataMapperException) {
                throw $dataMapperException->prependPath($key);
            }

            if (! $object instanceof $this->objectOrClass) {
                throw DataMapperException::error(sprintf('Invalid list element "%s" from %sResolver, could not create an instance of %s', $key, $sourceTypeEnum->value, $this->className()));
            }

            $objects[$key] = $object;
        }

        /** @var array<int|string, T> $objects */
        return $objects;
    }

    /**
     * @return array<int|string, mixed>
     * @throws DataMapperException
     */
    private function rootElement(SourceTypeEnum $sourceTypeEnum): array
    {
        $array = $this->source;

        if (! is_array($array)) {
            throw DataMapperException::error(sprintf('The %s source is not a %s', $sourceTypeEnum->value, $sourceTypeEnum->value));
        }

        foreach ($this->rootElementTree as $rootElement) {
            $found = false;
            foreach (array_keys($array) as $key) {
                if (strcasecmp((string) $key, $rootElement) === 0) {
                    $array = (array) $array[$key];
                    $found = true;
                    break;
                }
            }

            if (! $found && ! $this->forceInstance) {
                throw DataMapperException::error(sprintf('Root-Element "%s" not found in %s source data, you can use the forceInstance option to create an empty instance.', $rootElement, $sourceTypeEnum->value));
            }
        }

        return $array;
    }

    /**
     * @throws DataMapperException
     */
    private function boolValue(mixed $value, string $name): string|int|bool
    {
        if (! is_string($value) && ! is_int($value) && ! is_bool($value)) {
            throw $this->invalidValue($value, DataTypeEnum::BOOLEAN, $name);
        }

        return $value;
    }

    /**
     * @throws DataMapperException
     */
    private function intValue(mixed $value, string $name): string|int|float
    {
        if (! is_string($value) && ! is_int($value) && ! is_float($value)) {
            throw $this->invalidValue($value, DataTypeEnum::INTEGER, $name);
        }

        return $value;
    }

    /**
     * @throws DataMapperException
     */
    private function floatValue(mixed $value, string $name): string|float
    {
        if (! is_string($value) && ! is_float($value) && ! is_int($value)) {
            throw $this->invalidValue($value, DataTypeEnum::FLOAT, $name);
        }

        /** int to float is a widening conversion and stays lossless */
        return is_int($value) ? (float) $value : $value;
    }

    /**
     * @throws DataMapperException
     */
    private function stringValue(mixed $value, string $name): string
    {
        if ($value !== null && ! is_scalar($value)) {
            throw $this->invalidValue($value, DataTypeEnum::STRING, $name);
        }

        return (string) $value;
    }

    private function invalidValue(mixed $value, DataTypeEnum $dataTypeEnum, string $name): DataMapperException
    {
        return DataMapperException::error(
            sprintf(
                'Expected value of type %s for the target %s, got %s',
                strtolower($dataTypeEnum->name),
                $name,
                get_debug_type($value),
            )
        );
    }

    private function detectDataType(mixed $value): DataTypeEnum
    {
        return match (true) {
            $value === null => DataTypeEnum::NULL,
            is_bool($value) => DataTypeEnum::BOOLEAN,
            is_int($value) => DataTypeEnum::INTEGER,
            is_float($value) => DataTypeEnum::FLOAT,
            is_array($value) => DataTypeEnum::ARRAY,
            default => DataTypeEnum::STRING,
        };
    }

    /**
     * @param int|string[] $array
     * @return null|T
     * @throws DataMapperException|ReflectionException
     */
    private function resolveObject(
        DtoObjectResolver $dtoObjectResolver,
        array|string|int|null $array,
    ): ?object {
        $elementObject = $this->elementObject($this->dataConfig, $array, $this->objectOrClass);
        if (! $elementObject instanceof ObjectDtoInterface) {
            return null;
        }

        $object = $dtoObjectResolver->resolve($this->dataConfig, $elementObject);

        if (! is_object($object)) {
            return null;
        }

        /** @var T $object */
        return $object;
    }
}
