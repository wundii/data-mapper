<?php

declare(strict_types=1);

namespace Unit\Validator;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Wundii\DataMapper\Validator\ScalarValidator;

class ScalarValidatorTest extends TestCase
{
    /**
     * @return array<string, array{mixed, bool}>
     */
    public static function integers(): array
    {
        return [
            'int' => [5, true],
            'float without fraction' => [5.0, true],
            'float with fraction' => [5.5, false],
            'infinite' => [INF, false],
            'digits' => ['42', true],
            'signed' => ['-42', true],
            'surrounding spaces' => [' 42 ', true],
            'decimal string' => ['4.2', false],
            'thousands separator' => ['1.000', false],
            'text' => ['abc', false],
            'empty' => ['', false],
            'bool' => [true, false],
        ];
    }

    #[DataProvider('integers')]
    public function testIsInt(mixed $value, bool $expected): void
    {
        $this->assertSame($expected, (new ScalarValidator())->isInt($value));
    }

    /**
     * @return array<string, array{mixed, bool}>
     */
    public static function floats(): array
    {
        return [
            'int' => [5, true],
            'float' => [5.5, true],
            'us notation' => ['1234.56', true],
            'us notation with thousands separator' => ['1,234.56', true],
            'eu notation' => ['1.234,56', true],
            'eu decimal' => ['12,34', true],
            'leading separator' => [',5', true],
            'exponent' => ['1e3', true],
            'surrounding spaces' => [' 12,34 ', true],
            'currency' => ['12,34 €', false],
            'text' => ['abc', false],
            'empty' => ['', false],
            'bool' => [true, false],
            'array' => [[1.5], false],
        ];
    }

    #[DataProvider('floats')]
    public function testIsFloat(mixed $value, bool $expected): void
    {
        $this->assertSame($expected, (new ScalarValidator())->isFloat($value));
    }

    /**
     * @return array<string, array{mixed, bool}>
     */
    public static function booleans(): array
    {
        return [
            'bool' => [false, true],
            'zero' => [0, true],
            'one' => [1, true],
            'other int' => [2, false],
            'minus one' => [-1, false],
            'string one' => ['1', true],
            'true' => ['true', true],
            'yes' => ['yes', true],
            'off' => ['off', true],
            'upper case' => ['FALSE', true],
            'string minus one' => ['-1', false],
            'text' => ['abc', false],
            'empty' => ['', false],
            'blank' => [' ', false],
            'float' => [1.0, false],
        ];
    }

    #[DataProvider('booleans')]
    public function testIsBool(mixed $value, bool $expected): void
    {
        $this->assertSame($expected, (new ScalarValidator())->isBool($value));
    }
}
