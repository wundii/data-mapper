<?php

declare(strict_types=1);

namespace Integration;

use Integration\Objects\Types\TypeString;
use PHPUnit\Framework\TestCase;
use Wundii\DataMapper\DataConfig;
use Wundii\DataMapper\DataMapper;
use Wundii\DataMapper\Dto\CsvDto;
use Wundii\DataMapper\Enum\ApproachEnum;
use Wundii\DataMapper\Enum\SourceTypeEnum;
use Wundii\DataMapper\Exception\DataMapperException;

class ListMapperTest extends TestCase
{
    public function dataMapper(): DataMapper
    {
        return new DataMapper(new DataConfig(ApproachEnum::PROPERTY));
    }

    public function testSingleElementIsStillAList(): void
    {
        $xml = '<root><item><string>Nostromo</string></item></root>';

        $return = $this->dataMapper()->list()->xml($xml, TypeString::class);

        $this->assertEquals([new TypeString('Nostromo')], $return);
    }

    public function testEmptySourceReturnsEmptyList(): void
    {
        $this->assertSame([], $this->dataMapper()->list()->array([], TypeString::class));
        $this->assertSame([], $this->dataMapper()->list()->json('[]', TypeString::class));
        $this->assertSame([], $this->dataMapper()->list()->xml('<root/>', TypeString::class));
        $this->assertSame([], $this->dataMapper()->list()->object([], TypeString::class));
    }

    public function testKeysArePreserved(): void
    {
        $return = $this->dataMapper()->list()->json('{"a":{"string":"Nostromo"},"b":{"string":"Weyland-Yutani"}}', TypeString::class);

        $this->assertSame(['a', 'b'], array_keys($return));
    }

    public function testRootElementTree(): void
    {
        $return = $this->dataMapper()->list()->json('{"data":{"items":[{"string":"Nostromo"}]}}', TypeString::class, ['data', 'items']);

        $this->assertEquals([new TypeString('Nostromo')], $return);
    }

    public function testRootElementTreeNotFound(): void
    {
        $this->expectException(DataMapperException::class);
        $this->expectExceptionMessage('Root-Element "items" not found');

        $this->dataMapper()->list()->json('{"data":[]}', TypeString::class, ['items']);
    }

    public function testInvalidListElementThrowsException(): void
    {
        $this->expectException(DataMapperException::class);
        $this->expectExceptionMessage('Invalid list element "1" from ArrayResolver');

        $this->dataMapper()->list()->array([
            [
                'string' => 'Nostromo',
            ],
            'Weyland-Yutani',
        ], TypeString::class);
    }

    public function testInvalidObjectListElementThrowsException(): void
    {
        $this->expectException(DataMapperException::class);
        $this->expectExceptionMessage('Invalid list element "0" from ObjectResolver');

        $this->dataMapper()->list()->object(['Nostromo'], TypeString::class);
    }

    public function testObjectSourceWithoutToArrayThrowsException(): void
    {
        $this->expectException(DataMapperException::class);
        $this->expectExceptionMessage('must be an array of objects or an object with the method toArray');

        $this->dataMapper()->list()->object(new TypeString('Nostromo'), TypeString::class);
    }

    public function testSingleMappingDoesNotDetectLists(): void
    {
        $this->expectException(DataMapperException::class);
        $this->expectExceptionMessage('could not create an instance of');

        $this->dataMapper()->array([
            [
                'string' => 'Nostromo',
            ],
            [
                'string' => 'Weyland-Yutani',
            ],
        ], TypeString::class);
    }

    public function testCsvIsOnlyAvailableAsList(): void
    {
        $this->expectException(DataMapperException::class);
        $this->expectExceptionMessage('The Csv source can only be mapped as a list');

        $this->dataMapper()->map(SourceTypeEnum::CSV, new CsvDto("string\nNostromo\n"), TypeString::class);
    }

    public function testMapWithSourceTypeEnum(): void
    {
        $return = $this->dataMapper()->list()->map(SourceTypeEnum::CSV, new CsvDto("string\nNostromo\n"), TypeString::class);

        $this->assertEquals([new TypeString('Nostromo')], $return);
    }
}
