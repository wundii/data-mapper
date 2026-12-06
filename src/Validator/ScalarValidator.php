<?php

declare(strict_types=1);

namespace Wundii\DataMapper\Validator;

use Wundii\DataMapper\Enum\DataTypeEnum;
use Wundii\DataMapper\Exception\DataMapperException;

final class ScalarValidator
{
    public function isInt(mixed $value): bool
    {
        if (is_int($value)) {
            return true;
        }

        if (is_float($value)) {
            return is_finite($value) && floor($value) === $value;
        }

        return is_string($value) && (ctype_digit($value) || preg_match('/^[+-]?\d+$/', trim($value)) === 1);
    }

    public function isFloat(mixed $value): bool
    {
        if (is_int($value) || is_float($value)) {
            return true;
        }

        if (! is_string($value)) {
            return false;
        }

        if (is_numeric($value)) {
            return true;
        }

        $value = trim($value);

        /** us and eu notation, e.g. 1234.56 | 1,234.56 | 1.234,56 | 12,34 */
        return is_numeric($value) || preg_match('/^[+-]?(\d+([.,]\d+)*|[.,]\d+)$/', $value) === 1;
    }

    public function isBool(mixed $value): bool
    {
        if (is_bool($value)) {
            return true;
        }

        if (is_int($value)) {
            return $value === 0 || $value === 1;
        }

        if (in_array($value, ['1', '0', 'true', 'false'], true)) {
            return true;
        }

        return is_string($value)
            && trim($value) !== ''
            && filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) !== null;
    }

    /**
     * @throws DataMapperException
     */
    public function assertInt(mixed $value, string $target): void
    {
        if (! is_int($value) && (! is_string($value) || ! ctype_digit($value)) && ! $this->isInt($value)) {
            throw $this->exception(DataTypeEnum::INTEGER, $value, $target);
        }
    }

    /**
     * @throws DataMapperException
     */
    public function assertFloat(mixed $value, string $target): void
    {
        if (! is_float($value) && (! is_string($value) || ! is_numeric($value)) && ! $this->isFloat($value)) {
            throw $this->exception(DataTypeEnum::FLOAT, $value, $target);
        }
    }

    /**
     * @throws DataMapperException
     */
    public function assertBool(mixed $value, string $target): void
    {
        if (! is_bool($value) && $value !== '1' && $value !== '0' && ! $this->isBool($value)) {
            throw $this->exception(DataTypeEnum::BOOLEAN, $value, $target);
        }
    }

    private function exception(DataTypeEnum $dataTypeEnum, mixed $value, string $target): DataMapperException
    {
        return DataMapperException::error(sprintf(
            'Expected value of type %s for the target %s, got %s',
            $dataTypeEnum->value,
            $target,
            get_debug_type($value) . ' ' . var_export($value, true),
        ));
    }
}
