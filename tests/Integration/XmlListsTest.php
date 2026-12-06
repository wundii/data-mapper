<?php

declare(strict_types=1);

namespace Integration;

use Integration\Objects\Types\TypeString;
use MockClasses\Order\Order;
use PHPUnit\Framework\TestCase;
use SimpleXMLElement;
use Wundii\DataMapper\DataConfig;
use Wundii\DataMapper\DataMapper;
use Wundii\DataMapper\Enum\ApproachEnum;
use Wundii\DataMapper\Enum\SourceTypeEnum;

class XmlListsTest extends TestCase
{
    public function dataMapper(): DataMapper
    {
        $dataConfig = new DataConfig(ApproachEnum::PROPERTY);
        return new DataMapper($dataConfig);
    }

    public function testListOfStrings(): void
    {
        $file = __DIR__ . '/XmlFiles/ListStrings.xml';

        $return = $this->dataMapper()
            ->list()
            ->xml(file_get_contents($file), TypeString::class);

        $expected = [
            new TypeString('Nostromo'),
            new TypeString('Weyland-Yutani'),
        ];

        $this->assertCount(2, $return);
        $this->assertEquals($expected, $return);
    }

    public function testAlreadyParsedXmlAsSource(): void
    {
        $simpleXmlElement = new SimpleXMLElement('<orders><order><id>1</id></order><order><id>2</id></order></orders>');
        $dataMapper = new DataMapper(new DataConfig(ApproachEnum::PROPERTY));

        $order = $dataMapper->map(SourceTypeEnum::XML, $simpleXmlElement->order[1], Order::class);
        $orders = $dataMapper->list()->map(SourceTypeEnum::XML, $simpleXmlElement, Order::class);

        $this->assertSame(2, $order->id);
        $this->assertSame([1, 2], array_map(static fn (Order $order): int => $order->id, $orders));
    }
}
