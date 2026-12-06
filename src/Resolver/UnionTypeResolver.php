<?php

declare(strict_types=1);

namespace Wundii\DataMapper\Resolver;

use Wundii\DataMapper\Enum\DataTypeEnum;
use Wundii\DataMapper\Exception\DataMapperException;
use Wundii\DataMapper\Interface\ElementDtoInterface;
use Wundii\DataMapper\Validator\ScalarValidator;

final readonly class UnionTypeResolver
{
    public function __construct(
        private ScalarValidator $scalarValidator = new ScalarValidator(),
    ) {
    }

    /**
     * @param bool $isStructure // the value has child elements, e.g. an array or a xml element with children
     * @return array{0: DataTypeEnum, 1: ?string} the data type and the target type which fit to the value
     * @throws DataMapperException
     */
    public function resolve(ElementDtoInterface $elementDto, mixed $value, bool $isStructure): array
    {
        $unionTypes = $elementDto->getUnionTypes();
        $classes = array_values(array_filter(
            $unionTypes,
            static fn (string $unionType): bool => ! DataTypeEnum::tryFrom($unionType) instanceof DataTypeEnum,
        ));
        $has = static fn (DataTypeEnum $dataTypeEnum): bool => in_array($dataTypeEnum->value, $unionTypes, true);
        $class = count($classes) === 1 ? $classes[0] : null;

        if ($isStructure) {
            /**
             * array|Foo with Foo[] accepts one element or a list of them.
             * Only a list is an array, a xml element cannot be distinguished and is one element.
             */
            $isOneElement = $class !== null
                && $elementDto->getTargetType() === $class
                && (! is_array($value) || ! array_is_list($value));

            if ($has(DataTypeEnum::ARRAY) && ! is_object($value) && ! $isOneElement) {
                return [DataTypeEnum::ARRAY, $elementDto->getTargetType()];
            }

            if ($class !== null) {
                return [DataTypeEnum::OBJECT, $class];
            }
        }

        if (! $isStructure) {
            /** the native type of the value wins, so that the string '5' stays a string for int|string */
            $dataTypeEnum = match (true) {
                is_bool($value) && $has(DataTypeEnum::BOOLEAN) => DataTypeEnum::BOOLEAN,
                is_int($value) && $has(DataTypeEnum::INTEGER) => DataTypeEnum::INTEGER,
                (is_int($value) || is_float($value)) && $has(DataTypeEnum::FLOAT) => DataTypeEnum::FLOAT,
                is_string($value) && $has(DataTypeEnum::STRING) => DataTypeEnum::STRING,
                is_string($value) && $has(DataTypeEnum::INTEGER) && $this->scalarValidator->isInt($value) => DataTypeEnum::INTEGER,
                is_string($value) && $has(DataTypeEnum::FLOAT) && $this->scalarValidator->isFloat($value) => DataTypeEnum::FLOAT,
                is_string($value) && $has(DataTypeEnum::BOOLEAN) && $this->scalarValidator->isBool($value) => DataTypeEnum::BOOLEAN,
                is_scalar($value) && $has(DataTypeEnum::STRING) => DataTypeEnum::STRING,
                default => null,
            };

            if ($dataTypeEnum instanceof DataTypeEnum) {
                return [$dataTypeEnum, $elementDto->getTargetType()];
            }

            if ($class !== null && is_scalar($value)) {
                return [DataTypeEnum::OBJECT, $class];
            }
        }

        throw DataMapperException::error(sprintf(
            'The value of type %s does not match the union type %s for the target %s',
            get_debug_type($value),
            implode('|', $unionTypes),
            $elementDto->getName(),
        ));
    }
}
