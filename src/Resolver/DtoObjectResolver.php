<?php

declare(strict_types=1);

namespace Wundii\DataMapper\Resolver;

use ReflectionClass;
use ReflectionException;
use ReflectionMethod;
use ReflectionProperty;
use Throwable;
use Wundii\DataMapper\Dto\ReflectionObjectDto;
use Wundii\DataMapper\Enum\AccessibleEnum;
use Wundii\DataMapper\Enum\ApproachEnum;
use Wundii\DataMapper\Exception\DataMapperException;
use Wundii\DataMapper\Interface\ArrayDtoInterface;
use Wundii\DataMapper\Interface\DataConfigInterface;
use Wundii\DataMapper\Interface\ObjectDtoInterface;
use Wundii\DataMapper\Interface\TypeDtoInterface;
use Wundii\DataMapper\Interface\ValueDtoInterface;
use Wundii\DataMapper\Parser\ReflectionClassParser;

final class DtoObjectResolver
{
    /**
     * @var array<class-string, array<string, true>>
     */
    private static array $readOnlyCache = [];

    /**
     * @var array<string, array{0: ReflectionClass<object>, 1: ReflectionObjectDto}>
     */
    private array $classMetadataCache = [];

    private ?DtoArrayResolver $dtoArrayResolver = null;

    /**
     * @param mixed[] $parameters
     * @throws DataMapperException|ReflectionException
     */
    public function createInstance(
        DataConfigInterface $dataConfig,
        ObjectDtoInterface $objectDto,
        array $parameters = [],
    ): object {
        $object = $objectDto->getObject();
        $approach = $dataConfig->getApproach();
        $directValue = $objectDto->directValue();

        if (is_object($object)) {
            return $object;
        }

        if ($directValue) {
            if (enum_exists($object)) {
                return (new EnumResolver())->resolve($object, array_values($parameters)[0] ?? null);
            }

            $approach = ApproachEnum::CONSTRUCTOR;
        }

        $parameters = match ($approach) {
            ApproachEnum::CONSTRUCTOR => $parameters,
            default => [],
        };

        [$reflectionClass, $reflectionObjectDto] = $this->classMetadataCache[$object] ?? $this->classMetadata($object);
        $requiredParams = $reflectionObjectDto->getNumberOfRequiredConstructProperties();

        if ($approach === ApproachEnum::CONSTRUCTOR) {
            /**
             * a direct value (e.g. for DateTime) has the name of the target and not of the constructor parameter,
             * a list of parameters is passed on in the given order
             */
            if (
                $directValue
                || $reflectionObjectDto->getPropertiesConst() === []
                || ($parameters !== [] && array_is_list($parameters))
            ) {
                return $this->newInstance($reflectionClass->getName(), array_values($parameters));
            }

            $arguments = [];
            $missing = [];

            foreach ($reflectionObjectDto->getPropertiesConst() as $constructorParameter) {
                $name = $constructorParameter->getName();

                if (array_key_exists($name, $parameters)) {
                    $arguments[$name] = $parameters[$name];
                    continue;
                }

                if ($constructorParameter->isDefaultValueAvailable()) {
                    continue;
                }

                if ($constructorParameter->isNullable()) {
                    $arguments[$name] = null;
                    continue;
                }

                $missing[] = $name;
            }

            if ($missing !== []) {
                throw DataMapperException::error(sprintf('Missing required constructor parameter(s) %s for %s', implode(', ', $missing), $object));
            }

            return $this->newInstance($reflectionClass->getName(), $arguments);
        }

        if ($requiredParams === 0) {
            return $reflectionClass->newInstance();
        }

        $newInstance = $reflectionClass->newInstanceWithoutConstructor();

        if (
            $approach === ApproachEnum::SETTER
            && $requiredParams > 0
        ) {
            foreach ($reflectionObjectDto->getPropertiesConst() as $propertyDto) {
                $propertyName = $propertyDto->getName();
                $currentClass = $reflectionClass;

                if (! $currentClass->hasProperty($propertyName)) {
                    $parentClass = $currentClass->getParentClass();
                    if ($parentClass instanceof ReflectionClass) {
                        $currentClass = $parentClass;
                    }
                }

                if (! $currentClass->hasProperty($propertyName)) {
                    continue;
                }

                if (! $propertyDto->isDefaultValueAvailable()) {
                    continue;
                }

                $property = $currentClass->getProperty($propertyName);
                if (! $property->isReadOnly()) {
                    $property->setValue($newInstance, $propertyDto->getDefaultValue());
                }
            }
        }

        return $newInstance;
    }

    /**
     * @throws DataMapperException|ReflectionException
     */
    public function matchValue(
        DataConfigInterface $dataConfig,
        TypeDtoInterface $typeDto,
    ): mixed {
        return match (true) {
            $typeDto instanceof ArrayDtoInterface => ($this->dtoArrayResolver ??= new DtoArrayResolver($this))->resolve($dataConfig, $typeDto),
            $typeDto instanceof ObjectDtoInterface => $this->resolve($dataConfig, $typeDto),
            $typeDto instanceof ValueDtoInterface => $typeDto->getValue(),
            default => throw DataMapperException::error('TypeDtoInterface not implemented: ' . $typeDto::class),
        };
    }

    /**
     * @throws DataMapperException|ReflectionException
     */
    public function resolve(
        DataConfigInterface $dataConfig,
        ObjectDtoInterface $objectDto,
    ): ?object {
        $object = $objectDto->getObject();
        if (is_object($object) && $objectDto->getValue() === []) {
            return $object;
        }

        return match ($dataConfig->getApproach()) {
            ApproachEnum::CONSTRUCTOR => $this->constructor($dataConfig, $objectDto),
            ApproachEnum::PROPERTY => $this->properties($dataConfig, $objectDto),
            ApproachEnum::SETTER => $this->setters($dataConfig, $objectDto),
        };
    }

    /**
     * @throws DataMapperException|ReflectionException
     */
    private function constructor(
        DataConfigInterface $dataConfig,
        ObjectDtoInterface $objectDto,
        bool $resolveValues = true,
    ): object {
        if ($dataConfig->getApproach() === ApproachEnum::CONSTRUCTOR && is_object($objectDto->getObject())) {
            throw DataMapperException::error('You can not use constructor approach with an object');
        }

        $parameters = [];

        /**
         * createInstance() only consumes the parameters with the constructor approach.
         * Resolving them for the property/setter approach would build the whole object
         * tree a second time, which doubles the work per nesting level.
         */
        if ($resolveValues) {
            foreach ($objectDto->getValue() as $typeDto) {
                if ($typeDto->getDestination() === null) {
                    throw DataMapperException::error('Destination is not declared');
                }

                try {
                    $parameters[$typeDto->getDestination()] = $this->matchValue($dataConfig, $typeDto);
                } catch (DataMapperException $dataMapperException) {
                    throw $dataMapperException->prependPath($typeDto->getDestination());
                }
            }
        }

        return $this->createInstance($dataConfig, $objectDto, $parameters);
    }

    /**
     * @throws DataMapperException|ReflectionException
     */
    private function properties(
        DataConfigInterface $dataConfig,
        ObjectDtoInterface $objectDto,
    ): ?object {
        $setValues = $objectDto->directValue();
        $instance = $this->constructor($dataConfig, $objectDto, $objectDto->directValue());
        $isPrivate = $dataConfig->getAccessible() === AccessibleEnum::PRIVATE;
        $readOnlyProperties = self::$readOnlyCache[$instance::class] ?? $this->readOnlyProperties($instance);

        foreach ($objectDto->getValue() as $typeDto) {
            $destination = $typeDto->getDestination();

            if ($destination === null) {
                throw DataMapperException::error('Destination is not declared');
            }

            if (! property_exists($instance, $destination)) {
                continue;
            }

            $setValues = true;

            try {
                $value = $this->matchValue($dataConfig, $typeDto);

                /** a readonly property can only be initialized from outside via reflection */
                if ($isPrivate || isset($readOnlyProperties[$destination])) {
                    (new ReflectionProperty($instance, $destination))->setValue($instance, $value);
                    continue;
                }

                $instance->{$destination} = $value;
            } catch (DataMapperException $dataMapperException) {
                throw $dataMapperException->prependPath($destination);
            } catch (Throwable $throwable) {
                throw DataMapperException::fromThrowable(sprintf('Could not set the property %s::$%s', $instance::class, $destination), $throwable)
                    ->prependPath($destination);
            }
        }

        return $setValues ? $instance : null;
    }

    /**
     * @throws DataMapperException|ReflectionException
     */
    private function setters(
        DataConfigInterface $dataConfig,
        ObjectDtoInterface $objectDto,
    ): ?object {
        $setValues = $objectDto->directValue();
        $instance = $this->constructor($dataConfig, $objectDto, $objectDto->directValue());
        $isPrivate = $dataConfig->getAccessible() === AccessibleEnum::PRIVATE;

        foreach ($objectDto->getValue() as $typeDto) {
            $destination = $typeDto->getDestination();
            if ($destination === null) {
                throw DataMapperException::error('Destination is not declared');
            }

            if (! method_exists($instance, $destination)) {
                continue;
            }

            $setValues = true;

            try {
                $value = $this->matchValue($dataConfig, $typeDto);

                if ($isPrivate) {
                    (new ReflectionMethod($instance, $destination))->invoke($instance, $value);
                    continue;
                }

                $instance->{$destination}($value);
            } catch (DataMapperException $dataMapperException) {
                throw $dataMapperException->prependPath($destination);
            } catch (Throwable $throwable) {
                throw DataMapperException::fromThrowable(sprintf('Could not call the method %s::%s()', $instance::class, $destination), $throwable)
                    ->prependPath($destination);
            }
        }

        return $setValues ? $instance : null;
    }

    /**
     * @return array{0: ReflectionClass<object>, 1: ReflectionObjectDto}
     * @throws DataMapperException|ReflectionException
     */
    private function classMetadata(string $object): array
    {
        if (! class_exists($object)) {
            throw DataMapperException::error('Class does not exist: ' . $object);
        }

        $reflectionClassParser = new ReflectionClassParser();

        return $this->classMetadataCache[$object] = [
            $reflectionClassParser->reflectionClassCache($object),
            $reflectionClassParser->parse($object),
        ];
    }

    /**
     * @return array<string, true>
     */
    private function readOnlyProperties(object $instance): array
    {
        if (isset(self::$readOnlyCache[$instance::class])) {
            return self::$readOnlyCache[$instance::class];
        }

        $readOnlyProperties = [];
        foreach ((new ReflectionClass($instance))->getProperties() as $reflectionProperty) {
            if ($reflectionProperty->isReadOnly()) {
                $readOnlyProperties[$reflectionProperty->getName()] = true;
            }
        }

        return self::$readOnlyCache[$instance::class] = $readOnlyProperties;
    }

    /**
     * @param class-string $object
     * @param mixed[] $arguments
     * @throws DataMapperException
     */
    private function newInstance(string $object, array $arguments): object
    {
        try {
            return new $object(...$arguments);
        } catch (Throwable $throwable) {
            throw DataMapperException::fromThrowable('Could not create an instance of ' . $object, $throwable);
        }
    }
}
