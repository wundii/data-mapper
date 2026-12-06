<?php

declare(strict_types=1);

namespace Wundii\DataMapper\Resolver;

use BackedEnum;
use ReflectionEnum;
use ReflectionException;
use UnitEnum;
use Wundii\DataMapper\Exception\DataMapperException;
use Wundii\DataMapper\Validator\ScalarValidator;

final readonly class EnumResolver
{
    public function __construct(
        private ScalarValidator $scalarValidator = new ScalarValidator(),
    ) {
    }

    /**
     * @param class-string<UnitEnum> $enum
     * @throws DataMapperException|ReflectionException
     */
    public function resolve(string $enum, mixed $value): UnitEnum
    {
        if ($value instanceof $enum) {
            return $value;
        }

        $reflectionEnum = new ReflectionEnum($enum);
        $case = null;

        if (is_int($value) || is_string($value)) {
            if ($reflectionEnum->isBacked()) {
                /** @var class-string<BackedEnum> $enum */
                $isIntBacked = (string) $reflectionEnum->getBackingType() === 'int';

                $case = match (true) {
                    $isIntBacked && $this->scalarValidator->isInt($value) => $enum::tryFrom((int) $value),
                    ! $isIntBacked => $enum::tryFrom((string) $value),
                    default => null,
                };
            } elseif (is_string($value) && $reflectionEnum->hasCase($value)) {
                $case = $reflectionEnum->getCase($value)->getValue();
            }
        }

        if ($case instanceof UnitEnum) {
            return $case;
        }

        $allowed = array_map(
            static fn (UnitEnum $unitEnum): string => (string) ($unitEnum instanceof BackedEnum ? $unitEnum->value : $unitEnum->name),
            $enum::cases(),
        );

        throw DataMapperException::error(sprintf(
            'Invalid value %s for the enum %s, allowed values: %s',
            is_scalar($value) ? var_export($value, true) : get_debug_type($value),
            $enum,
            implode(', ', $allowed),
        ));
    }
}
