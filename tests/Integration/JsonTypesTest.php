<?php

declare(strict_types=1);

namespace Integration;

use Integration\Objects\Types\TypeArray;
use Integration\Objects\Types\TypeBool;
use Integration\Objects\Types\TypeFloat;
use Integration\Objects\Types\TypeInt;
use Integration\Objects\Types\TypeNull;
use Integration\Objects\Types\TypeObject;
use Integration\Objects\Types\TypeObjectArray;
use Integration\Objects\Types\TypeString;
use PHPUnit\Framework\TestCase;
use Wundii\DataMapper\DataConfig;
use Wundii\DataMapper\DataMapper;
use Wundii\DataMapper\Enum\ApproachEnum;

class JsonTypesTest extends TestCase
{
    public function dataMapper(bool $strict = true): DataMapper
    {
        $dataConfig = new DataConfig(ApproachEnum::PROPERTY, strict: $strict);
        return new DataMapper($dataConfig);
    }

    public function testNull(): void
    {
        $file = __DIR__ . '/JsonFiles/TypeNull01.json';

        $return = $this->dataMapper()
            ->json(file_get_contents($file), TypeNull::class);

        $expected = new TypeNull(null);

        $this->assertInstanceOf(TypeNull::class, $return);
        $this->assertEquals($expected, $return);
        $this->assertNull($return->string);

        $file = __DIR__ . '/JsonFiles/TypeNull02.json';

        $return = $this->dataMapper()
            ->json(file_get_contents($file), TypeNull::class);

        $expected = new TypeNull(null);

        $this->assertInstanceOf(TypeNull::class, $return);
        $this->assertEquals($expected, $return);
        $this->assertNull($return->string);
    }

    public function testBoolClassic(): void
    {
        $file = __DIR__ . '/JsonFiles/TypeBool01.json';

        $return = $this->dataMapper()
            ->json(file_get_contents($file), TypeBool::class);

        $expected = new TypeBool(true, false);

        $this->assertInstanceOf(TypeBool::class, $return);
        $this->assertEquals($expected, $return);
    }

    public function testBoolInt(): void
    {
        $file = __DIR__ . '/JsonFiles/TypeBool02.json';

        $return = $this->dataMapper()
            ->json(file_get_contents($file), TypeBool::class);

        $expected = new TypeBool(true, false);

        $this->assertInstanceOf(TypeBool::class, $return);
        $this->assertEquals($expected, $return);
    }

    public function testBoolYesNo(): void
    {
        $file = __DIR__ . '/JsonFiles/TypeBool03.json';

        $return = $this->dataMapper()
            ->json(file_get_contents($file), TypeBool::class);

        $expected = new TypeBool(true, false);

        $this->assertInstanceOf(TypeBool::class, $return);
        $this->assertEquals($expected, $return);
    }

    public function testBoolOnOff(): void
    {
        $file = __DIR__ . '/JsonFiles/TypeBool04.json';

        $return = $this->dataMapper()
            ->json(file_get_contents($file), TypeBool::class);

        $expected = new TypeBool(true, false);

        $this->assertInstanceOf(TypeBool::class, $return);
        $this->assertEquals($expected, $return);
    }

    public function testIntClassic(): void
    {
        $file = __DIR__ . '/JsonFiles/TypeInt01.json';

        $return = $this->dataMapper()
            ->json(file_get_contents($file), TypeInt::class);

        $expected = new TypeInt(22);

        $this->assertInstanceOf(TypeInt::class, $return);
        $this->assertEquals($expected, $return);
    }

    public function testIntConvert(): void
    {
        $file = __DIR__ . '/JsonFiles/TypeInt02.json';

        $return = $this->dataMapper(false)
            ->json(file_get_contents($file), TypeInt::class);

        $expected = new TypeInt(33);

        $this->assertInstanceOf(TypeInt::class, $return);
        $this->assertEquals($expected, $return);

        $file = __DIR__ . '/JsonFiles/TypeInt03.json';

        $return = $this->dataMapper(false)
            ->json(file_get_contents($file), TypeInt::class);

        $expected = new TypeInt(44);

        $this->assertInstanceOf(TypeInt::class, $return);
        $this->assertEquals($expected, $return);
    }

    public function testFloatClassic(): void
    {
        $file = __DIR__ . '/JsonFiles/TypeFloat01.json';

        $return = $this->dataMapper()
            ->json(file_get_contents($file), TypeFloat::class);

        $expected = new TypeFloat(12.34);

        $this->assertInstanceOf(TypeFloat::class, $return);
        $this->assertEquals($expected, $return);
    }

    public function testFloatConvert(): void
    {
        $file = __DIR__ . '/JsonFiles/TypeFloat02.json';

        $return = $this->dataMapper()
            ->json(file_get_contents($file), TypeFloat::class);

        $expected = new TypeFloat(12.0);

        $this->assertInstanceOf(TypeFloat::class, $return);
        $this->assertEquals($expected, $return);

        $file = __DIR__ . '/JsonFiles/TypeFloat03.json';

        $return = $this->dataMapper()
            ->json(file_get_contents($file), TypeFloat::class);

        $expected = new TypeFloat(56.78);

        $this->assertInstanceOf(TypeFloat::class, $return);
        $this->assertEquals($expected, $return);

        $file = __DIR__ . '/JsonFiles/TypeFloat04.json';

        $return = $this->dataMapper()
            ->json(file_get_contents($file), TypeFloat::class);

        $expected = new TypeFloat(12.34);

        $this->assertInstanceOf(TypeFloat::class, $return);
        $this->assertEquals($expected, $return);

        $file = __DIR__ . '/JsonFiles/TypeFloat05.json';

        $return = $this->dataMapper()
            ->json(file_get_contents($file), TypeFloat::class);

        $expected = new TypeFloat(1234.56);

        $this->assertInstanceOf(TypeFloat::class, $return);
        $this->assertEquals($expected, $return);
    }

    public function testString(): void
    {
        $file = __DIR__ . '/JsonFiles/TypeString.json';

        $return = $this->dataMapper()
            ->json(file_get_contents($file), TypeString::class);

        $expected = new TypeString('Nostromo');

        $this->assertInstanceOf(TypeString::class, $return);
        $this->assertEquals($expected, $return);
    }

    public function testArray(): void
    {
        $file = __DIR__ . '/JsonFiles/TypeArray.json';

        $return = $this->dataMapper()
            ->json(file_get_contents($file), TypeArray::class);

        $expected = new TypeArray(
            [
                'one',
                'two',
            ],
            [
                1,
                2,
            ],
            [
                3.3,
                4.4,
            ],
        );

        $this->assertInstanceOf(TypeArray::class, $return);
        $this->assertEquals($expected, $return);
    }

    public function testObject(): void
    {
        $file = __DIR__ . '/JsonFiles/TypeObject.json';

        $return = $this->dataMapper()
            ->json(file_get_contents($file), TypeObject::class);

        $expected = new TypeObject(
            new TypeString('Nostromo'),
        );

        $this->assertInstanceOf(TypeObject::class, $return);
        $this->assertEquals($expected, $return);
    }

    public function testObjectArray(): void
    {
        $file = __DIR__ . '/JsonFiles/TypeObjectArray.json';

        $return = $this->dataMapper()
            ->json(file_get_contents($file), TypeObjectArray::class);

        $expected = new TypeObjectArray(
            [
                new TypeString('one'),
                new TypeString('two'),
            ],
        );

        $this->assertInstanceOf(TypeObjectArray::class, $return);
        $this->assertEquals($expected, $return);
    }

    public function testStringCrossTypes(): void
    {
        $file = __DIR__ . '/JsonFiles/TypeStringWithInt.json';

        $return = $this->dataMapper()
            ->json(file_get_contents($file), TypeString::class);

        $expected = new TypeString('12345');

        $this->assertInstanceOf(TypeString::class, $return);
        $this->assertEquals($expected, $return);
    }
}
