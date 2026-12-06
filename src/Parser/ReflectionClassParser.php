<?php

declare(strict_types=1);

namespace Wundii\DataMapper\Parser;

use ReflectionClass;
use ReflectionException;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionProperty;
use ReflectionUnionType;
use Throwable;
use Wundii\DataMapper\Dto\AnnotationDto;
use Wundii\DataMapper\Dto\AttributeDto;
use Wundii\DataMapper\Dto\ElementDto;
use Wundii\DataMapper\Dto\MethodDto;
use Wundii\DataMapper\Dto\ParameterDto;
use Wundii\DataMapper\Dto\PropertyDto;
use Wundii\DataMapper\Dto\ReflectionObjectDto;
use Wundii\DataMapper\Enum\AccessibleEnum;
use Wundii\DataMapper\Enum\AttributeOriginEnum;
use Wundii\DataMapper\Enum\MethodTypeEnum;
use Wundii\DataMapper\Exception\DataMapperException;
use Wundii\DataMapper\Interface\ConverterAttributeInterface;
use Wundii\DataMapper\Resolver\ReflectionAnnotationResolver;
use Wundii\DataMapper\Resolver\ReflectionElementResolver;

/**
 * @template T of object
 * @extends AbstractReflectionParser<T>
 */
class ReflectionClassParser extends AbstractReflectionParser
{
    private ReflectionAnnotationResolver $reflectionAnnotationResolver;

    /**
     * @param class-string<T>|T $objectOrClass
     * @throws ReflectionException
     * @throws DataMapperException
     */
    public function parse(object|string $objectOrClass, bool $takeValue = false): ReflectionObjectDto
    {
        if (! is_object($objectOrClass) && interface_exists($objectOrClass)) {
            throw DataMapperException::invalidArgument(sprintf('%s: interfaces are not allowed', $objectOrClass));
        }

        if (! is_object($objectOrClass) && ! class_exists($objectOrClass)) {
            throw DataMapperException::invalidArgument(sprintf('object %s does not exist', $objectOrClass));
        }

        /** the structure of a class is parsed once, only the values are read per object */
        if ($takeValue && is_object($objectOrClass)) {
            $reflectionObjectDto = $this->parse($objectOrClass::class);

            try {
                return $this->withValues($reflectionObjectDto, $objectOrClass);
            } catch (Throwable $throwable) {
                throw DataMapperException::fromThrowable('Could not read the values of ' . $objectOrClass::class, $throwable);
            }
        }

        $reflectionObjectDto = $this->reflectionObjectDtoCache($objectOrClass, false);
        if ($reflectionObjectDto instanceof ReflectionObjectDto) {
            return $reflectionObjectDto;
        }

        $useStatementsDto = (new ReflectionUseParser())->parse($objectOrClass);
        $this->reflectionAnnotationResolver = new ReflectionAnnotationResolver($useStatementsDto);

        $reflectionClass = $this->reflectionClassCache($objectOrClass);
        $attributesClass = $this->resolveAttributes($reflectionClass, AttributeOriginEnum::TARGET_CLASS);
        $propertiesClass = $this->resolvePropertiesClass($reflectionClass, $objectOrClass);
        $propertiesConst = [];
        $methodsGetClass = [];
        $methodsOthClass = [];
        $methodsSetClass = [];

        foreach ($reflectionClass->getMethods() as $reflectionMethod) {
            $method = $this->resolveMethods($reflectionMethod, $objectOrClass);

            switch ($method->getMethodTypeEnum()) {
                case MethodTypeEnum::GETTER:
                    $methodsGetClass[] = $method;
                    break;
                case MethodTypeEnum::SETTER:
                    $methodsSetClass[] = $method;
                    break;
                default:
                    $methodsOthClass[] = $method;
                    break;
            }

            $propertiesConst += $this->resolvePropertiesConst($reflectionMethod, $objectOrClass);
        }

        $reflectionObjectDto = new ReflectionObjectDto(
            $attributesClass,
            $propertiesClass,
            $propertiesConst,
            $methodsGetClass,
            $methodsOthClass,
            $methodsSetClass,
        );

        return $this->setReflectionObjectDtoCache($objectOrClass, false, $reflectionObjectDto);
    }

    /**
     * @param ReflectionClass<T>|ReflectionMethod|ReflectionProperty|ReflectionParameter $reflection
     * @return AttributeDto[]
     */
    private function resolveAttributes(
        ReflectionClass|ReflectionMethod|ReflectionProperty|ReflectionParameter $reflection,
        AttributeOriginEnum $attributeOriginEnum,
    ): array {
        $attributes = [];

        foreach ($reflection->getAttributes() as $attribute) {
            // attributes of packages that are not installed (e.g. dev-only documentation attributes) are irrelevant for mapping
            if (! class_exists($attribute->getName())) {
                continue;
            }

            $arguments = [];
            /** @phpstan-ignore-next-line */
            $classProperties = $this->reflectionClassPropertiesCache($attribute->getName());

            foreach ($attribute->getArguments() as $property => $argument) {
                if (is_int($property)) {
                    $property = $classProperties[$property] ?? $property;
                }

                $arguments[$property] = $argument;
            }

            $instance = is_a($attribute->getName(), ConverterAttributeInterface::class, true)
                ? $attribute->newInstance()
                : null;

            $attributes[] = new AttributeDto(
                $attributeOriginEnum,
                $reflection->getName(),
                $attribute->getName(),
                $arguments,
                $instance instanceof ConverterAttributeInterface ? $instance : null,
            );
        }

        return $attributes;
    }

    /**
     * @param ReflectionClass<T> $reflectionClass
     * @param class-string<T>|T $objectOrClass
     * @return PropertyDto[]
     * @throws ReflectionException
     */
    private function resolvePropertiesClass(
        ReflectionClass $reflectionClass,
        object|string $objectOrClass,
    ): array {
        $properties = [];

        $constructorAnnotation = null;
        if ($reflectionClass->hasMethod('__construct')) {
            $constructorMethod = $reflectionClass->getMethod('__construct');
            $constructorAnnotation = $this->reflectionAnnotationResolver->resolve($constructorMethod->getDocComment());
        }

        foreach ($reflectionClass->getProperties() as $reflectionProperty) {
            if ($reflectionProperty->isPromoted()) {
                // Skip promoted properties, as they are already handled in the constructor
                continue;
            }

            $annotation = $this->reflectionAnnotationResolver->resolve($reflectionProperty->getDocComment());
            if (! $annotation instanceof AnnotationDto && $constructorAnnotation instanceof AnnotationDto) {
                $annotation = $constructorAnnotation;
            }

            $attributes = $this->resolveAttributes($reflectionProperty, AttributeOriginEnum::TARGET_PROPERTY);
            $elementDto = $this->reflectionElementsCache(
                $objectOrClass,
                $reflectionProperty,
                $reflectionProperty,
                $annotation,
            );

            $properties[$reflectionProperty->getName()] = new PropertyDto(
                $elementDto->getAccessibleEnum(),
                $elementDto->getName(),
                $elementDto->getDataType(),
                $elementDto->getTargetType(),
                $elementDto->isNullable(),
                $elementDto->isDefaultValueAvailable(),
                $elementDto->getDefaultValue(),
                null,
                $annotation,
                $attributes,
                $elementDto->getUnionTypes(),
                $this->converterAttribute($attributes),
            );
        }

        return $properties;
    }

    /**
     * @param class-string<T>|T $objectOrClass
     * @throws ReflectionException
     */
    private function resolveMethods(
        ReflectionMethod $reflectionMethod,
        object|string $objectOrClass,
    ): MethodDto {
        $classString = is_object($objectOrClass) ? $objectOrClass::class : $objectOrClass;
        $returnType = $reflectionMethod->getReturnType() ?? null;
        $returnType = match (true) {
            $returnType instanceof ReflectionNamedType => $returnType->getName(),
            $returnType instanceof ReflectionUnionType => implode('|', $returnType->getTypes()),
            default => null,
        };

        $returnType = is_string($returnType) ? strtolower($returnType) : $returnType;

        $methodTypEnum = match (true) {
            $returnType === 'void', $returnType === 'self', $returnType === $classString => MethodTypeEnum::SETTER,
            is_string($returnType) && $returnType !== 'void' => MethodTypeEnum::GETTER,
            default => MethodTypeEnum::OTHER,
        };

        $attributes = $this->resolveAttributes($reflectionMethod, AttributeOriginEnum::TARGET_METHOD);
        $annotation = $this->reflectionAnnotationResolver->resolve($reflectionMethod->getDocComment());

        $firstElementDto = null;
        $parameters = [];
        foreach ($reflectionMethod->getParameters() as $reflectionParameter) {
            $elementDto = $this->reflectionElementsCache(
                $objectOrClass,
                $reflectionMethod,
                $reflectionParameter,
                $annotation,
            );

            $firstElementDto = $firstElementDto instanceof ElementDto
                ? $firstElementDto
                : $elementDto;

            $parameters[] = new ParameterDto(
                $elementDto->getName(),
                $elementDto->getTypes(),
                $elementDto->isDefaultValueAvailable(),
                $elementDto->getDefaultValue(),
            );
        }

        if ($methodTypEnum === MethodTypeEnum::SETTER && count($parameters) !== 1) {
            $methodTypEnum = MethodTypeEnum::OTHER;
        }

        if ($methodTypEnum === MethodTypeEnum::GETTER && $parameters !== []) {
            $methodTypEnum = MethodTypeEnum::OTHER;
        }

        return new MethodDto(
            $methodTypEnum,
            ReflectionElementResolver::accessible($reflectionMethod),
            $reflectionMethod->getName(),
            $firstElementDto?->getDataType() ?? '',
            $firstElementDto?->getTargetType(),
            $firstElementDto?->isNullable() ?? false,
            null,
            $firstElementDto?->getTypes() ?? [],
            $annotation,
            $parameters,
            $attributes,
            $firstElementDto?->getUnionTypes() ?? [],
            $this->converterAttribute($attributes),
        );
    }

    /**
     * @param class-string<T>|T $objectOrClass
     * @return PropertyDto[]
     * @throws ReflectionException
     */
    private function resolvePropertiesConst(
        ReflectionMethod $reflectionMethod,
        object|string $objectOrClass,
    ): array {
        if (strcasecmp($reflectionMethod->getName(), '__construct') !== 0) {
            return [];
        }

        $properties = [];

        $annotation = $this->reflectionAnnotationResolver->resolve($reflectionMethod->getDocComment());

        foreach ($reflectionMethod->getParameters() as $reflectionParameter) {
            $attributes = $this->resolveAttributes($reflectionParameter, AttributeOriginEnum::TARGET_PROPERTY);
            $elementDto = $this->reflectionElementsCache(
                $objectOrClass,
                $reflectionMethod,
                $reflectionParameter,
                $annotation,
            );

            $properties[$reflectionParameter->getName()] = new PropertyDto(
                $elementDto->getAccessibleEnum(),
                $elementDto->getName(),
                $elementDto->getDataType(),
                $elementDto->getTargetType(),
                $elementDto->isNullable(),
                $elementDto->isDefaultValueAvailable(),
                $elementDto->getDefaultValue(),
                null,
                $annotation,
                $attributes,
                $elementDto->getUnionTypes(),
                $this->converterAttribute($attributes),
            );
        }

        return $properties;
    }

    /**
     * @param T $object
     * @throws DataMapperException|ReflectionException
     */
    private function withValues(ReflectionObjectDto $reflectionObjectDto, object $object): ReflectionObjectDto
    {
        $reflectionClass = $this->reflectionClassCache($object);
        $constructorClass = $reflectionClass->getConstructor()?->getDeclaringClass();

        $propertiesClass = [];
        foreach ($reflectionObjectDto->getPropertiesClass() as $name => $propertyDto) {
            $propertiesClass[$name] = $propertyDto->withValue($reflectionClass->getProperty($name)->getValue($object));
        }

        $propertiesConst = [];
        foreach ($reflectionObjectDto->getPropertiesConst() as $name => $propertyDto) {
            $propertiesConst[$name] = $constructorClass instanceof ReflectionClass && $propertyDto->getAccessibleEnum() === AccessibleEnum::PUBLIC
                ? $propertyDto->withValue($constructorClass->getProperty($name)->getValue($object))
                : $propertyDto;
        }

        $methodGetters = [];
        foreach ($reflectionObjectDto->getMethodGetters() as $methodDto) {
            $methodGetters[] = $methodDto->withValue($reflectionClass->getMethod($methodDto->getName())->invoke($object));
        }

        return new ReflectionObjectDto(
            $reflectionObjectDto->getAttributesClass(),
            $propertiesClass,
            $propertiesConst,
            $methodGetters,
            $reflectionObjectDto->getMethodOther(),
            $reflectionObjectDto->getMethodSetters(),
        );
    }

    /**
     * @param AttributeDto[] $attributes
     */
    private function converterAttribute(array $attributes): ?ConverterAttributeInterface
    {
        foreach ($attributes as $attribute) {
            if ($attribute->getConverterAttribute() instanceof ConverterAttributeInterface) {
                return $attribute->getConverterAttribute();
            }
        }

        return null;
    }
}
