<?php

declare(strict_types=1);

namespace Integration;

use Integration\Objects\Types\TypeBool;
use Integration\Objects\Types\TypeFloat;
use Integration\Objects\Types\TypeInt;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Wundii\DataMapper\DataConfig;
use Wundii\DataMapper\DataMapper;
use Wundii\DataMapper\Enum\ApproachEnum;
use Wundii\DataMapper\Exception\DataMapperException;

class StrictModeTest extends TestCase
{
    private function strictByDefault(): DataMapper
    {
        return new DataMapper(new DataConfig(ApproachEnum::PROPERTY));
    }

    private function lenient(): DataMapper
    {
        return new DataMapper(new DataConfig(ApproachEnum::PROPERTY, strict: false));
    }

    /**
     * @return array<string, array{class-string, string, mixed, mixed}>
     */
    public static function validValues(): array
    {
        return [
            'int' => [TypeInt::class, 'int', 22, 22],
            'int string' => [TypeInt::class, 'int', ' 22 ', 22],
            'int negative string' => [TypeInt::class, 'int', '-22', -22],
            'int leading zero' => [TypeInt::class, 'int', '007', 7],
            'int float without fraction' => [TypeInt::class, 'int', 22.0, 22],
            'float' => [TypeFloat::class, 'float', 12.34, 12.34],
            'float int' => [TypeFloat::class, 'float', 12, 12.0],
            'float string' => [TypeFloat::class, 'float', '12.34', 12.34],
            'float eu' => [TypeFloat::class, 'float', '1.234,56', 1234.56],
            'float us' => [TypeFloat::class, 'float', '1,234.56', 1234.56],
            'bool' => [TypeBool::class, 'active', true, true],
            'bool int' => [TypeBool::class, 'active', 0, false],
            'bool yes' => [TypeBool::class, 'active', 'yes', true],
            'bool off' => [TypeBool::class, 'active', 'off', false],
        ];
    }

    /**
     * @param class-string $class
     */
    #[DataProvider('validValues')]
    public function testStrictAcceptsLosslessValues(string $class, string $property, mixed $value, mixed $expected): void
    {
        $return = $this->strictByDefault()->array([
            $property => $value,
        ], $class);

        $this->assertSame($expected, $return->{$property});
    }

    /**
     * @return array<string, array{class-string, string, mixed, string, mixed}>
     */
    public static function invalidValues(): array
    {
        return [
            'int text' => [TypeInt::class, 'int', 'abc', "Expected value of type int for the target int, got string 'abc'", 0],
            'int with suffix' => [TypeInt::class, 'int', '12abc', "Expected value of type int for the target int, got string '12abc'", 12],
            'int empty' => [TypeInt::class, 'int', '', "Expected value of type int for the target int, got string ''", 0],
            'int fraction' => [TypeInt::class, 'int', 33.33, 'Expected value of type int for the target int, got float 33.33', 33],
            'float text' => [TypeFloat::class, 'float', 'xyz', "Expected value of type float for the target float, got string 'xyz'", 0.0],
            'float currency' => [TypeFloat::class, 'float', '12,34 €', "Expected value of type float for the target float, got string '12,34 €'", 12.34],
            'bool text' => [TypeBool::class, 'active', 'maybe', "Expected value of type bool for the target active, got string 'maybe'", false],
            'bool int' => [TypeBool::class, 'active', 2, 'Expected value of type bool for the target active, got int 2', false],
        ];
    }

    /**
     * @param class-string $class
     */
    #[DataProvider('invalidValues')]
    public function testStrictRejectsLossyValues(string $class, string $property, mixed $value, string $message, mixed $lenientValue): void
    {
        $this->assertNotNull($lenientValue);
        $this->expectException(DataMapperException::class);
        $this->expectExceptionMessage($message);

        $this->strictByDefault()->array([
            $property => $value,
        ], $class);
    }

    /**
     * @param class-string $class
     */
    #[DataProvider('invalidValues')]
    public function testLenientConvertsAsFarAsPossible(string $class, string $property, mixed $value, string $message, mixed $expected): void
    {
        $return = $this->lenient()->array([
            $property => $value,
        ], $class);

        $this->assertSame($expected, $return->{$property});
    }

    public function testStrictXml(): void
    {
        $this->expectException(DataMapperException::class);
        $this->expectExceptionMessage("Expected value of type int for the target int, got string 'abc'");

        $this->strictByDefault()->xml('<root><int>abc</int></root>', TypeInt::class);
    }

    public function testStrictObjectKeepsBoolValue(): void
    {
        $return = $this->strictByDefault()->object(new TypeBool(false, false), TypeBool::class);

        $this->assertFalse($return->active);
    }
}
