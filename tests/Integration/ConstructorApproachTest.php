<?php

declare(strict_types=1);

namespace Integration;

use MockClasses\ConstructorValidation;
use PHPUnit\Framework\TestCase;
use Wundii\DataMapper\DataConfig;
use Wundii\DataMapper\DataMapper;
use Wundii\DataMapper\Enum\ApproachEnum;
use Wundii\DataMapper\Exception\DataMapperException;

class ConstructorApproachTest extends TestCase
{
    public function dataMapper(): DataMapper
    {
        return new DataMapper(new DataConfig(ApproachEnum::CONSTRUCTOR));
    }

    public function testConstructorIsCalled(): void
    {
        $return = $this->dataMapper()->array([
            'note' => 'hello',
            'name' => 'nostromo',
            'id' => 5,
        ], ConstructorValidation::class);

        $this->assertSame(5, $return->id);
        $this->assertSame('NOSTROMO', $return->name);
        $this->assertSame('hello', $return->note);
    }

    public function testConstructorLogicIsNotSkipped(): void
    {
        $this->expectException(DataMapperException::class);
        $this->expectExceptionMessage('The id must not be negative');

        $this->dataMapper()->array([
            'id' => -5,
        ], ConstructorValidation::class);
    }

    public function testDefaultAndNullableParametersAreOptional(): void
    {
        $return = $this->dataMapper()->array([
            'id' => 5,
        ], ConstructorValidation::class);

        $this->assertSame('DEFAULT', $return->name);
        $this->assertNull($return->note);
    }

    public function testMissingRequiredParameterThrowsException(): void
    {
        $this->expectException(DataMapperException::class);
        $this->expectExceptionMessage('Missing required constructor parameter(s) id for ' . ConstructorValidation::class);

        $this->dataMapper()->array([
            'name' => 'nostromo',
        ], ConstructorValidation::class);
    }
}
