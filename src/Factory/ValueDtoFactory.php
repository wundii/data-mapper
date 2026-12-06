<?php

declare(strict_types=1);

namespace Wundii\DataMapper\Factory;

use Wundii\DataMapper\Dto\Type\BoolDto;
use Wundii\DataMapper\Dto\Type\FloatDto;
use Wundii\DataMapper\Dto\Type\IntDto;
use Wundii\DataMapper\Exception\DataMapperException;
use Wundii\DataMapper\Validator\ScalarValidator;

final readonly class ValueDtoFactory
{
    public function __construct(
        private bool $strict,
        private ScalarValidator $scalarValidator = new ScalarValidator(),
    ) {
    }

    /**
     * @throws DataMapperException
     */
    public function bool(bool|int|float|string $value, string $destination): BoolDto
    {
        if ($this->strict) {
            $this->scalarValidator->assertBool($value, $destination);
        }

        return new BoolDto(is_float($value) ? (string) $value : $value, $destination);
    }

    /**
     * @throws DataMapperException
     */
    public function float(bool|int|float|string $value, string $destination): FloatDto
    {
        if ($this->strict) {
            $this->scalarValidator->assertFloat($value, $destination);
        }

        return new FloatDto(is_string($value) ? $value : (float) $value, $destination);
    }

    /**
     * @throws DataMapperException
     */
    public function int(bool|int|float|string $value, string $destination): IntDto
    {
        if ($this->strict) {
            $this->scalarValidator->assertInt($value, $destination);
        }

        return new IntDto($value, $destination);
    }
}
