<?php

declare(strict_types=1);

namespace Wundii\DataMapper\Resolver;

use ReflectionClass;
use ReflectionException;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionProperty;
use ReflectionType;
use ReflectionUnionType;
use Traversable;
use Wundii\DataMapper\Dto\AnnotationDto;
use Wundii\DataMapper\Dto\ElementDto;
use Wundii\DataMapper\Enum\AccessibleEnum;
use Wundii\DataMapper\Enum\DataTypeEnum;

class ReflectionElementResolver
{
    /**
     * @param string[] $types
     * @return string[]
     */
    public function getTargetTypes(
        string $name,
        array $types,
        ?AnnotationDto $annotationDto,
    ): array {
        $types = array_merge($types, $annotationDto?->getVariables() ?? []);

        /**
         * The exact name has to win, otherwise a property like $settings would be
         * matched as "tings". Stripping the prefix is only a fallback for setter
         * method names like setMyStrings against the doc block parameter myStrings.
         */
        $names = [$name];
        if (str_starts_with($name, 'set')) {
            $names[] = substr($name, 3);
        }

        foreach ($names as $searchName) {
            foreach ($annotationDto?->getParameterDto() ?? [] as $parameterDto) {
                if (strcasecmp($parameterDto->getParameter(), $searchName) === 0) {
                    $types = array_merge($types, $parameterDto->getTypes());
                    break 2;
                }
            }
        }

        return array_values(array_unique($types));
    }

    /**
     * @param string[] $types
     */
    public function getTargetType(array $types, object|string $objectOrClass): ?string
    {
        foreach ($types as $type) {
            if (class_exists($type) || interface_exists($type)) {
                return $type;
            }

            if (str_ends_with($type, '[]')) {
                $classType = substr($type, 0, -2);
                if (class_exists($classType) || interface_exists($classType)) {
                    return $classType;
                }

                $classType = DataTypeEnum::fromString($classType);
                if ($classType instanceof DataTypeEnum) {
                    return $classType->value;
                }
            }

            if (str_starts_with(strtolower($type), 'array<')) {
                $elementType = $this->extractGenericElementType($type);
                if ($elementType === null || strtolower($elementType) === 'mixed') {
                    return null;
                }

                if (class_exists($elementType) || interface_exists($elementType)) {
                    return $elementType;
                }

                $dataType = DataTypeEnum::fromString($elementType);
                if ($dataType instanceof DataTypeEnum) {
                    return $dataType->value;
                }
            }

            if (strtolower($type) === 'self') {
                if (is_object($objectOrClass)) {
                    return $objectOrClass::class;
                }

                return $objectOrClass;
            }
        }

        return null;
    }

    /**
     * @param string[] $targetTypes
     */
    public function getDataType(bool $oneType, array $targetTypes): string|DataTypeEnum
    {
        if (! $oneType) {
            return count($this->getUnionTypes($targetTypes)) > 1
                ? DataTypeEnum::UNION
                : DataTypeEnum::NULL;
        }

        foreach ($targetTypes as $targetType) {
            if (strtolower($targetType) === 'self') {
                return DataTypeEnum::OBJECT;
            }

            $targetType = DataTypeEnum::fromString($targetType);

            if ($targetType === DataTypeEnum::NULL) {
                continue;
            }

            if (is_string($targetType) && str_ends_with($targetType, '[]')) {
                continue;
            }

            if (is_string($targetType) && (class_exists($targetType) || interface_exists($targetType))) {
                return DataTypeEnum::OBJECT;
            }

            return $targetType;
        }

        return DataTypeEnum::NULL;
    }

    /**
     * @param string[] $targetTypes
     * @return string[]
     */
    public function getUnionTypes(array $targetTypes): array
    {
        $unionTypes = [];

        foreach ($targetTypes as $targetType) {
            if (str_ends_with($targetType, '[]') || str_starts_with(strtolower($targetType), 'array<')) {
                $unionTypes[] = DataTypeEnum::ARRAY->value;
                continue;
            }

            $dataType = DataTypeEnum::fromString($targetType);

            if ($dataType === DataTypeEnum::NULL || $dataType === DataTypeEnum::UNION) {
                continue;
            }

            if ($dataType instanceof DataTypeEnum) {
                $unionTypes[] = $dataType->value;
                continue;
            }

            if (class_exists($dataType) || interface_exists($dataType) || enum_exists($dataType)) {
                $unionTypes[] = $dataType;
            }
        }

        return array_values(array_unique($unionTypes));
    }

    /**
     * @param string[] $types
     */
    public function isNullable(array $types): bool
    {
        $types = array_map(strtolower(...), $types);

        return in_array('null', $types, true);
    }

    /**
     * @param string[] $types
     */
    public function isOneType(array $types): bool
    {
        if (count($types) === 1) {
            return true;
        }

        $tmp = [];
        foreach ($types as $type) {
            if (strtolower($type) === 'null') {
                continue;
            }

            /** Foo[] is only a more precise description of array, so that array|Foo[] is one type */
            if (str_ends_with($type, '[]') || str_starts_with(strtolower($type), 'array<')) {
                $type = 'array';
            }

            $tmp[] = strtolower($type);
        }

        return count(array_unique($tmp)) === 1;
    }

    public static function accessible(ReflectionProperty|ReflectionMethod $reflection): AccessibleEnum
    {
        if ($reflection->isPublic()) {
            return AccessibleEnum::PUBLIC;
        }

        if ($reflection->isProtected()) {
            return AccessibleEnum::PROTECTED;
        }

        return AccessibleEnum::PRIVATE;
    }

    /**
     * @return string[]
     */
    public function types(null|ReflectionType $type): array
    {
        $types = [];

        if ($type instanceof ReflectionNamedType) {
            /** the mapper always creates an array for an iterable */
            $types[] = $type->getName() === 'iterable' ? 'array' : $type->getName();
            if ($type->allowsNull() && $type->getName() !== 'null') {
                $types[] = 'null';
            }
        }

        if ($type instanceof ReflectionUnionType) {
            foreach ($type->getTypes() as $unionType) {
                if (! $unionType instanceof ReflectionNamedType) {
                    continue;
                }

                $types[] = $unionType->getName();
            }
        }

        /** iterable is reported as Traversable|array, the mapper always creates an array */
        if (in_array('array', $types, true)) {
            $types = array_values(array_filter($types, static fn (string $type): bool => $type !== Traversable::class));
        }

        return $types;
    }

    /**
     * @throws ReflectionException
     */
    public function resolve(
        object|string $objectOrClass,
        ReflectionProperty|ReflectionMethod $reflectionMethod,
        ReflectionProperty|ReflectionParameter $reflectionParameter,
        ?AnnotationDto $annotationDto
    ): ElementDto {
        $name = $reflectionParameter->getName();
        $types = $this->types($reflectionParameter->getType());

        $targetTypes = $this->getTargetTypes($name, $types, $annotationDto);

        $oneType = $this->isOneType($targetTypes);
        $nullable = $this->isNullable($targetTypes);

        $dataType = $this->getDataType($oneType, $targetTypes);
        $targetType = $this->getTargetType($targetTypes, $objectOrClass);

        /** a promoted parameter has the visibility of its property and not of the constructor */
        $promotedClass = $reflectionParameter instanceof ReflectionParameter && $reflectionParameter->isPromoted()
            ? $reflectionParameter->getDeclaringClass()
            : null;

        $accessibleEnum = $promotedClass instanceof ReflectionClass
            ? self::accessible($promotedClass->getProperty($name))
            : self::accessible($reflectionMethod);

        $isDefaultValueAvailable = $reflectionParameter instanceof ReflectionProperty
            ? $reflectionParameter->hasDefaultValue()
            : $reflectionParameter->isDefaultValueAvailable();

        $defaultValue = $isDefaultValueAvailable
            ? $reflectionParameter->getDefaultValue()
            : null;

        return new ElementDto(
            $name,
            $dataType,
            $targetType,
            $nullable,
            $accessibleEnum,
            $isDefaultValueAvailable,
            $defaultValue,
            $types,
            $dataType === DataTypeEnum::UNION ? $this->getUnionTypes($targetTypes) : [],
        );
    }

    private function extractGenericElementType(string $type): ?string
    {
        if (! preg_match('/^array<(.+)>$/i', $type, $matches)) {
            return null;
        }

        $inner = trim($matches[1]);

        if (str_contains($inner, ',')) {
            $parts = explode(',', $inner);
            $inner = trim(end($parts));
        }

        return $inner !== '' ? $inner : null;
    }
}
