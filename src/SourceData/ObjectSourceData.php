<?php

declare(strict_types=1);

namespace Wundii\DataMapper\SourceData;

use Override;
use ReflectionException;
use UnitEnum;
use Wundii\DataMapper\Dto\PropertyDto;
use Wundii\DataMapper\Dto\ReflectionObjectDto;
use Wundii\DataMapper\Dto\Type\ArrayDto;
use Wundii\DataMapper\Dto\Type\NullDto;
use Wundii\DataMapper\Dto\Type\ObjectDto;
use Wundii\DataMapper\Dto\Type\StringDto;
use Wundii\DataMapper\Enum\DataTypeEnum;
use Wundii\DataMapper\Enum\SourceTypeEnum;
use Wundii\DataMapper\Exception\DataMapperException;
use Wundii\DataMapper\Interface\ConverterAttributeInterface;
use Wundii\DataMapper\Interface\DataConfigInterface;
use Wundii\DataMapper\Interface\ElementDtoInterface;
use Wundii\DataMapper\Parser\ReflectionClassParser;
use Wundii\DataMapper\Resolver\DtoObjectResolver;

/**
 * @template T of object
 * @extends AbstractSourceData<T>
 */
final class ObjectSourceData extends AbstractSourceData
{
    public const SOURCE_TYPE = SourceTypeEnum::OBJECT;

    /**
     * @param ElementDtoInterface[] $availableDataList
     * @throws DataMapperException|ReflectionException
     */
    public function elementArray(
        DataConfigInterface $dataConfig,
        array $availableDataList,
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

        foreach ($availableDataList as $key => $availableData) {
            $name = $availableData->getName();
            $value = $this->scalarValue($availableData);
            $objectPropertyDto = null;

            if ($dataType === DataTypeEnum::OBJECT) {
                $object = $availableData->getValue();
                if (! is_object($object)) {
                    throw DataMapperException::error(sprintf('Element array invalid object type for %s', $name));
                }

                $objectPropertyDto = (new ReflectionClassParser())->parse($object, true);
            }

            try {
                $data = match ($dataType) {
                    DataTypeEnum::INTEGER => $this->valueDtoFactory->int($value, $name),
                    DataTypeEnum::FLOAT => $this->valueDtoFactory->float($value, $name),
                    DataTypeEnum::OBJECT => $this->objectDto($dataConfig, $objectPropertyDto, $type, $name),
                    DataTypeEnum::STRING => new StringDto($availableData->getStringValue(), $name),
                    default => throw DataMapperException::error(sprintf('Element array invalid element data type %s for the target %s', $type, $name)),
                };
            } catch (DataMapperException $dataMapperException) {
                throw $dataMapperException->prependPath($key);
            }

            if ($dataType === DataTypeEnum::OBJECT && $data->getValue() === []) {
                continue;
            }

            $dataList[] = $data;
        }

        return new ArrayDto($dataList, $destination);
    }

    /**
     * @throws DataMapperException|ReflectionException
     */
    public function objectDto(
        DataConfigInterface $dataConfig,
        ReflectionObjectDto $reflectionObjectDto,
        null|string|object $object,
        null|string $destination = null,
    ): ObjectDto {
        $dataList = [];

        if (is_string($object)) {
            $object = $dataConfig->mapClassName($object);
        }

        /** @phpstan-ignore-next-line */
        $targetReflectionObjectDto = $this->resolveObjectDto($object ?: '');
        $approach = $dataConfig->getApproach();

        foreach ($reflectionObjectDto->availableData() as $availableData) {
            $elementDto = $targetReflectionObjectDto->findElementDto($approach, $availableData->getterName());
            if (! $elementDto instanceof ElementDtoInterface) {
                continue;
            }

            $value = $this->scalarValue($availableData);
            $name = $elementDto->getName();
            $dataType = $elementDto->getDataType();
            $targetType = $elementDto->getTargetType();
            $childPropertyDtos = [];
            $childObjectDto = null;

            $sourceValue = $availableData->getValue();

            if ($elementDto->isNullable() && ($sourceValue === null || $sourceValue === '')) {
                $dataType = DataTypeEnum::NULL;
            }

            $converterAttribute = $elementDto->getConverterAttribute();
            if (
                $converterAttribute instanceof ConverterAttributeInterface
                && ($dataType !== DataTypeEnum::NULL || ! $elementDto->isNullable())
            ) {
                $dataList[] = $this->convertValue($dataConfig, $elementDto, $converterAttribute, $availableData->getValue(), $name);
                continue;
            }

            if ($dataType === DataTypeEnum::UNION) {
                $unionValue = $availableData->getValue();
                [$dataType, $targetType] = $this->resolveUnionType($elementDto, $unionValue, is_array($unionValue) || is_object($unionValue), $name);
            }

            if ($dataType === DataTypeEnum::ARRAY) {
                $childPropertyDtos = $this->arrayToPropertyDtos($availableData);
            }

            if ($dataType === DataTypeEnum::OBJECT) {
                $objectDtoValue = $sourceValue;
                if (! is_object($objectDtoValue)) {
                    throw DataMapperException::error(sprintf('Element array invalid object type for %s', $name));
                }

                /** an enum case has no properties to read, it is taken as it is */
                if ($objectDtoValue instanceof UnitEnum) {
                    $dataList[] = new ObjectDto($objectDtoValue, [], $name);
                    continue;
                }

                $childObjectDto = (new ReflectionClassParser())->parse($objectDtoValue, true);
            }

            try {
                $data = match ($dataType) {
                    DataTypeEnum::NULL => new NullDto($name),
                    DataTypeEnum::INTEGER => $this->valueDtoFactory->int($value, $name),
                    DataTypeEnum::FLOAT => $this->valueDtoFactory->float($value, $name),
                    DataTypeEnum::BOOLEAN => $this->valueDtoFactory->bool($value, $name),
                    DataTypeEnum::ARRAY => $this->elementArray($dataConfig, $childPropertyDtos, $targetType, $name),
                    DataTypeEnum::OBJECT => $this->objectDto($dataConfig, $childObjectDto, $targetType, $name),
                    DataTypeEnum::STRING => new StringDto($availableData->getStringValue(), $name),
                    default => throw DataMapperException::error(sprintf('Element object invalid element data type for the target %s', $name)),
                };
            } catch (DataMapperException $dataMapperException) {
                throw $dataMapperException->prependPath($name);
            }

            $dataList[] = $data;
        }

        return new ObjectDto($object ?: '', $dataList, $destination);
    }

    /**
     * @return T
     * @throws DataMapperException|ReflectionException
     */
    #[Override]
    public function resolve(): object
    {
        $dtoObjectResolver = new DtoObjectResolver();
        $classString = $this->className();

        if (! is_object($this->source)) {
            throw DataMapperException::error(sprintf('The %s source is not an object', self::SOURCE_TYPE->value));
        }

        $object = $this->mapObject($dtoObjectResolver, $this->source);
        if ($object instanceof $classString) {
            /** @var T $object */
            return $object;
        }

        if ($this->forceInstance) {
            $object = $dtoObjectResolver->createInstance($this->dataConfig, new ObjectDto($classString, []));
            if ($object instanceof $classString) {
                /** @var T $object */
                return $object;
            }
        }

        throw DataMapperException::error('Invalid object from ObjectResolver, could not create an instance of ' . $classString);
    }

    /**
     * @return array<int|string, T>
     * @throws DataMapperException|ReflectionException
     */
    #[Override]
    public function resolveList(): array
    {
        $dtoObjectResolver = new DtoObjectResolver();
        $classString = $this->className();

        if (is_object($this->source)) {
            if (! method_exists($this->source, 'toArray')) {
                throw DataMapperException::error(sprintf('The %s source for a list must be an array of objects or an object with the method toArray', self::SOURCE_TYPE->value));
            }

            return $this->arraySourceData($this->source)->resolveList(self::SOURCE_TYPE);
        }

        if (! is_array($this->source)) {
            throw DataMapperException::error(sprintf('The %s source is not a array or object', self::SOURCE_TYPE->value));
        }

        $objects = [];
        foreach ($this->source as $key => $child) {
            try {
                $object = is_object($child)
                    ? $this->mapObject($dtoObjectResolver, $child)
                    : null;
            } catch (DataMapperException $dataMapperException) {
                throw $dataMapperException->prependPath($key);
            }

            if (! $object instanceof $classString) {
                throw DataMapperException::error(sprintf('Invalid list element "%s" from ObjectResolver, could not create an instance of %s', $key, $classString));
            }

            $objects[$key] = $object;
        }

        /** @var array<int|string, T> $objects */
        return $objects;
    }

    /**
     * @throws DataMapperException|ReflectionException
     */
    private function mapObject(DtoObjectResolver $dtoObjectResolver, object $source): ?object
    {
        if (method_exists($source, 'toArray')) {
            return $this->arraySourceData($source)->resolve(self::SOURCE_TYPE);
        }

        $objectPropertyDto = (new ReflectionClassParser())->parse($source, true);

        return $this->resolveObject($dtoObjectResolver, $objectPropertyDto);
    }

    /**
     * @return ArraySourceData<T>
     */
    private function arraySourceData(object $object): ArraySourceData
    {
        /** @var array<int|string, mixed> $array */
        $array = method_exists($object, 'toArray') ? $object->toArray() : [];

        return new ArraySourceData(
            $this->dataConfig,
            $array,
            $this->objectOrClass,
            $this->rootElementTree,
            $this->forceInstance,
        );
    }

    /**
     * the real scalar value is required for the strict mode, e.g. false would be an empty string
     */
    private function scalarValue(ElementDtoInterface $elementDto): bool|int|float|string
    {
        $value = $elementDto->getValue();

        if (is_bool($value) || is_int($value) || is_float($value)) {
            return $value;
        }

        return $elementDto->getStringValue();
    }

    /**
     * @return ElementDtoInterface[]
     */
    private function arrayToPropertyDtos(ElementDtoInterface $elementDto): array
    {
        $propertyDtos = [];

        $array = $elementDto->getValue();
        if (is_iterable($array)) {
            foreach ($array as $key => $value) {
                if (! is_string($key) && ! is_int($key)) {
                    throw DataMapperException::error('Invalid array key type, expected string or int.');
                }

                $propertyDtos[$key] = new PropertyDto(
                    $elementDto->getAccessibleEnum(),
                    $elementDto->getName(),
                    $elementDto->getDataType(),
                    $elementDto->getTargetType(),
                    $elementDto->isNullable(),
                    value: $value,
                );
            }
        }

        return $propertyDtos;
    }

    /**
     * @return null|T
     * @throws DataMapperException|ReflectionException
     */
    private function resolveObject(
        DtoObjectResolver $dtoObjectResolver,
        ReflectionObjectDto $reflectionObjectDto,
    ): ?object {
        $objectDto = $this->objectDto($this->dataConfig, $reflectionObjectDto, $this->objectOrClass);
        $object = $dtoObjectResolver->resolve($this->dataConfig, $objectDto);

        if (! is_object($object)) {
            return null;
        }

        /** @var T $object */
        return $object;
    }
}
