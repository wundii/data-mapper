<?php

declare(strict_types=1);

namespace Wundii\DataMapper\SourceData;

use Exception;
use Override;
use ReflectionException;
use SimpleXMLElement;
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
use Wundii\DataMapper\Interface\ObjectDtoInterface;
use Wundii\DataMapper\Resolver\DtoObjectResolver;

/**
 * @template T of object
 * @extends AbstractSourceData<T>
 */
final class XmlSourceData extends AbstractSourceData
{
    public const SOURCE_TYPE = SourceTypeEnum::XML;

    /**
     * @throws DataMapperException|ReflectionException
     */
    public function elementArray(
        DataConfigInterface $dataConfig,
        SimpleXMLElement $xmlElement,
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

        foreach ($xmlElement->children() as $child) {
            $name = $child->getName();
            $value = (string) $child;

            try {
                $data = match ($dataType) {
                    DataTypeEnum::INTEGER => $this->valueDtoFactory->int($value, $name),
                    DataTypeEnum::FLOAT => $this->valueDtoFactory->float($value, $name),
                    /** @phpstan-ignore-next-line argument.type */
                    DataTypeEnum::OBJECT => $this->elementObject($dataConfig, $child, $type, $name),
                    DataTypeEnum::STRING => new StringDto($value, $name),
                    default => throw DataMapperException::error('Element array invalid element data type for the target ' . $name),
                };
            } catch (DataMapperException $dataMapperException) {
                throw $dataMapperException->prependPath($child->getName());
            }

            if ($data === null) {
                continue;
            }

            $dataList[] = $data;
        }

        return new ArrayDto($dataList, $destination);
    }

    /**
     * @param class-string<T>|T|null $objectOrClass
     * @throws DataMapperException|ReflectionException
     */
    public function elementObject(
        DataConfigInterface $dataConfig,
        SimpleXMLElement $xmlElement,
        null|string|object $objectOrClass,
        null|string $destination = null,
    ): ?ObjectDtoInterface {
        $dataList = [];

        if (is_string($objectOrClass)) {
            $objectOrClass = $dataConfig->mapClassName($objectOrClass);
        }

        if ($xmlElement->count() === 0) {
            if ($destination === null) {
                return null;
            }

            $value = (string) $xmlElement;
            $dataList[] = new StringDto($value, $destination);

            return new ObjectDto($objectOrClass ?: '', $dataList, $destination, true);
        }

        /** @phpstan-ignore-next-line */
        $reflectionObjectDto = $this->resolveObjectDto($objectOrClass ?: '');
        $approach = $dataConfig->getApproach();

        foreach ($xmlElement->children() as $child) {
            $elementDto = $reflectionObjectDto->findElementDto($approach, $child->getName());
            if (! $elementDto instanceof ElementDtoInterface) {
                continue;
            }

            $value = (string) $child;
            $name = $elementDto->getName();
            $dataType = $elementDto->getDataType();
            $targetType = $elementDto->getTargetType();

            /** an element with children has no own text in a compact xml, but it is not empty */
            if ($elementDto->isNullable() && $value === '' && $child->count() === 0) {
                $dataType = DataTypeEnum::NULL;
            }

            $converterAttribute = $elementDto->getConverterAttribute();
            if (
                $converterAttribute instanceof ConverterAttributeInterface
                && ($dataType !== DataTypeEnum::NULL || ! $elementDto->isNullable())
            ) {
                $dataList[] = $this->convertValue($dataConfig, $elementDto, $converterAttribute, $child->count() > 0 ? $child : $value, $child->getName());
                continue;
            }

            if ($dataType === DataTypeEnum::UNION) {
                [$dataType, $targetType] = $this->resolveUnionType($elementDto, $value, $child->count() > 0, $child->getName());
            }

            try {
                $data = match ($dataType) {
                    DataTypeEnum::NULL => new NullDto($name),
                    DataTypeEnum::INTEGER => $this->valueDtoFactory->int($value, $name),
                    DataTypeEnum::FLOAT => $this->valueDtoFactory->float($value, $name),
                    DataTypeEnum::BOOLEAN => $this->valueDtoFactory->bool($value, $name),
                    DataTypeEnum::ARRAY => $this->elementArray($dataConfig, $child, $targetType, $name),
                    /** @phpstan-ignore-next-line */
                    DataTypeEnum::OBJECT => $this->elementObject($dataConfig, $child, $targetType, $name),
                    DataTypeEnum::STRING => new StringDto($value, $name),
                    default => throw DataMapperException::error('Element object invalid element data type for the target ' . $name),
                };
            } catch (DataMapperException $dataMapperException) {
                throw $dataMapperException->prependPath($child->getName());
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
    public function resolve(): object
    {
        $dtoObjectResolver = new DtoObjectResolver();
        $xmlElement = $this->rootElement();

        $object = $this->resolveObject($dtoObjectResolver, $xmlElement);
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

        throw DataMapperException::error('Invalid object from XmlResolver, could not create an instance of ' . $this->className());
    }

    /**
     * @return array<int, T>
     * @throws DataMapperException|ReflectionException
     */
    #[Override]
    public function resolveList(): array
    {
        $dtoObjectResolver = new DtoObjectResolver();
        $xmlElement = $this->rootElement();

        $objects = [];
        foreach ($xmlElement->children() as $child) {
            try {
                $object = $this->resolveObject($dtoObjectResolver, $child);
            } catch (DataMapperException $dataMapperException) {
                throw $dataMapperException->prependPath(count($objects));
            }

            if (! $object instanceof $this->objectOrClass) {
                throw DataMapperException::error(sprintf('Invalid list element "%s" (%d) from XmlResolver, could not create an instance of %s', $child->getName(), count($objects), $this->className()));
            }

            $objects[] = $object;
        }

        /** @var array<int, T> $objects */
        return $objects;
    }

    /**
     * @throws DataMapperException
     */
    private function rootElement(): SimpleXMLElement
    {
        $sourceType = self::SOURCE_TYPE;

        if (! is_string($this->source) && ! $this->source instanceof SimpleXMLElement) {
            throw DataMapperException::error(sprintf('The %s source is not a string or SimpleXmlElement', $sourceType->value));
        }

        if ($this->source instanceof SimpleXMLElement) {
            $xmlElement = $this->source;
        } else {
            $useInternalErrors = libxml_use_internal_errors(true);

            try {
                $xmlElement = new SimpleXmlElement($this->source);
            } catch (Exception $exception) {
                throw DataMapperException::error(sprintf('Invalid %s: %s', $sourceType->value, $exception->getMessage()), (int) $exception->getCode(), $exception);
            } finally {
                libxml_clear_errors();
                libxml_use_internal_errors($useInternalErrors);
            }
        }

        foreach ($this->rootElementTree as $rootElement) {
            $found = false;
            foreach ($xmlElement->children() as $child) {
                if (strcasecmp($child->getName(), $rootElement) === 0) {
                    $xmlElement = $child;
                    $found = true;
                    break;
                }
            }

            if (! $found && ! $this->forceInstance) {
                throw DataMapperException::error(sprintf('Root-Element "%s" not found in %s source data, you can use the forceInstance option to create an empty instance.', $rootElement, $sourceType->value));
            }
        }

        return $xmlElement;
    }

    /**
     * @return null|T
     * @throws DataMapperException|ReflectionException
     */
    private function resolveObject(
        DtoObjectResolver $dtoObjectResolver,
        SimpleXMLElement $xmlElement,
    ): ?object {
        $elementObject = $this->elementObject($this->dataConfig, $xmlElement, $this->objectOrClass);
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
