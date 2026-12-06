<?php

declare(strict_types=1);

namespace Wundii\DataMapper\Dto;

use Wundii\DataMapper\Attribute\SourceData;
use Wundii\DataMapper\Attribute\TargetData;
use Wundii\DataMapper\Enum\AccessibleEnum;
use Wundii\DataMapper\Enum\ApproachEnum;
use Wundii\DataMapper\Interface\ElementDtoInterface;

final class ReflectionObjectDto
{
    /**
     * @var array<string, array<int|string, ElementDtoInterface|null>>
     */
    private array $findElementDtoCache = [];

    private ?int $numberOfRequiredConstructProperties = null;

    /**
     * @param AttributeDto[] $attributesClass
     * @param PropertyDto[] $propertiesClass
     * @param PropertyDto[] $propertiesConst
     * @param MethodDto[] $methodGetters
     * @param MethodDto[] $methodOthers
     * @param MethodDto[] $methodSetters
     */
    public function __construct(
        private readonly array $attributesClass,
        private readonly array $propertiesClass,
        private readonly array $propertiesConst,
        private readonly array $methodGetters,
        private readonly array $methodOthers,
        private readonly array $methodSetters,
    ) {
    }

    /**
     * @return AttributeDto[]
     */
    public function getAttributesClass(): array
    {
        return $this->attributesClass;
    }

    /**
     * @return PropertyDto[]
     */
    public function getPropertiesClass(): array
    {
        return $this->propertiesClass;
    }

    /**
     * @return PropertyDto[]
     */
    public function getPropertiesConst(): array
    {
        return $this->propertiesConst;
    }

    /**
     * @return MethodDto[]
     */
    public function getMethodGetters(): array
    {
        return $this->methodGetters;
    }

    /**
     * @return MethodDto[]
     */
    public function getMethodOther(): array
    {
        return $this->methodOthers;
    }

    /**
     * @return MethodDto[]
     */
    public function getMethodSetters(): array
    {
        return $this->methodSetters;
    }

    /**
     * @return AttributeDto[]
     */
    public function getAttributes(): array
    {
        $attributes = $this->attributesClass;

        foreach ($this->getProperties() as $propertyDto) {
            $attributes = array_merge($attributes, $propertyDto->getAttributes());
        }

        foreach ($this->getMethods() as $methodDto) {
            $attributes = array_merge($attributes, $methodDto->getAttributes());
        }

        return $attributes;
    }

    /**
     * @return PropertyDto[]
     */
    public function getProperties(): array
    {
        $properties = $this->propertiesClass;
        return array_merge($properties, $this->propertiesConst);
    }

    /**
     * @return MethodDto[]
     */
    public function getMethods(): array
    {
        $methods = $this->methodGetters;
        $methods = array_merge($methods, $this->methodSetters);
        return array_merge($methods, $this->methodOthers);
    }

    /**
     * @return ElementDtoInterface[]
     */
    public function availableData(): array
    {
        $data = [];
        foreach ($this->getProperties() as $propertyDto) {
            if ($propertyDto->getAccessibleEnum() !== AccessibleEnum::PUBLIC) {
                continue;
            }

            $data[$propertyDto->getName()] = $propertyDto;

            foreach ($propertyDto->getAttributes() as $attribute) {
                if ($attribute->getClassString() !== SourceData::class) {
                    continue;
                }

                if (! is_string($attribute->getArguments()['target'])) {
                    continue;
                }

                $data[$attribute->getArguments()['target']] = $propertyDto;
            }
        }

        foreach ($this->methodGetters as $methodGetter) {
            if ($methodGetter->getAccessibleEnum() !== AccessibleEnum::PUBLIC) {
                continue;
            }

            $data[$methodGetter->getName()] = $methodGetter;

            foreach ($methodGetter->getAttributes() as $attribute) {
                if ($attribute->getClassString() !== SourceData::class) {
                    continue;
                }

                if (! is_string($attribute->getArguments()['target'])) {
                    continue;
                }

                $data[$attribute->getArguments()['target']] = $methodGetter;
            }
        }

        return $data;
    }

    public function findElementDto(ApproachEnum $approachEnum, string $name): ?ElementDtoInterface
    {
        $approach = $approachEnum->value;
        if (isset($this->findElementDtoCache[$approach][$name])) {
            return $this->findElementDtoCache[$approach][$name];
        }

        if (array_key_exists($name, $this->findElementDtoCache[$approach] ?? [])) {
            return null;
        }

        $elementDto = match ($approachEnum) {
            ApproachEnum::CONSTRUCTOR => $this->propertiesConst,
            ApproachEnum::PROPERTY => $this->getProperties(),
            ApproachEnum::SETTER => $this->methodSetters,
        };

        foreach ($elementDto as $propertyDto) {
            $propertyName = $propertyDto->getName();

            foreach ($propertyDto->getAttributes() as $attribute) {
                if (
                    $attribute->getClassString() === TargetData::class
                    && $attribute->getArguments()['alias'] === $name
                ) {
                    return $this->findElementDtoCache[$approach][$name] = $propertyDto;
                }
            }

            if (
                $approachEnum === ApproachEnum::SETTER
                && strcasecmp(substr($propertyName, 3), $name) === 0
            ) {
                return $this->findElementDtoCache[$approach][$name] = $propertyDto;
            }

            if (strcasecmp($propertyName, $name) === 0) {
                return $this->findElementDtoCache[$approach][$name] = $propertyDto;
            }
        }

        $this->findElementDtoCache[$approach][$name] = null;

        return null;
    }

    public function getNumberOfRequiredConstructProperties(): int
    {
        return $this->numberOfRequiredConstructProperties ??= count(array_filter(
            $this->propertiesConst,
            static fn (PropertyDto $propertyDto): bool => ! $propertyDto->isDefaultValueAvailable(),
        ));
    }
}
