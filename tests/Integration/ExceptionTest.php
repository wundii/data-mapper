<?php

declare(strict_types=1);

namespace Integration;

use DateMalformedStringException;
use Error;
use Exception;
use Integration\Objects\Types\TypeString;
use InvalidArgumentException;
use MockClasses\ConstructorValidation;
use MockClasses\Order\Customer;
use MockClasses\Order\Discount;
use MockClasses\Order\Item;
use MockClasses\Order\Order;
use MockClasses\RootConstructor;
use MockClasses\RootInterface;
use MockClasses\UninitializedSource;
use PHPUnit\Framework\TestCase;
use TypeError;
use Wundii\DataMapper\DataConfig;
use Wundii\DataMapper\DataMapper;
use Wundii\DataMapper\Enum\ApproachEnum;
use Wundii\DataMapper\Exception\DataMapperException;
use Wundii\DataMapper\Exception\DataMapperInvalidArgumentException;

class ExceptionTest extends TestCase
{
    public function dataMapper(ApproachEnum $approachEnum = ApproachEnum::PROPERTY): DataMapper
    {
        return new DataMapper(new DataConfig($approachEnum));
    }

    /**
     * @param mixed[] $array
     */
    private function exception(array $array, string $class = Order::class, ApproachEnum $approachEnum = ApproachEnum::PROPERTY): DataMapperException
    {
        try {
            $this->dataMapper($approachEnum)->array($array, $class);
        } catch (DataMapperException $dataMapperException) {
            return $dataMapperException;
        }

        $this->fail('DataMapperException was not thrown');
    }

    public function testPathOfANestedObject(): void
    {
        $dataMapperException = $this->exception([
            'customer' => [
                'id' => 'abc',
            ],
        ]);

        $this->assertSame('customer.id', $dataMapperException->getPath());
        $this->assertSame("Expected value of type int for the target id, got string 'abc'", $dataMapperException->getRawMessage());
        $this->assertSame("Expected value of type int for the target id, got string 'abc' (path: customer.id)", $dataMapperException->getMessage());
    }

    public function testPathOfAnArrayOfObjects(): void
    {
        $dataMapperException = $this->exception([
            'items' => [
                [
                    'sku' => 'A',
                    'price' => '1,5',
                ],
                [
                    'sku' => 'B',
                    'price' => 'free',
                ],
            ],
        ]);

        $this->assertSame('items.1.price', $dataMapperException->getPath());
    }

    public function testPathOfAList(): void
    {
        try {
            $this->dataMapper()->list()->json('[{"id":1},{"id":"abc"}]', Order::class);
            $this->fail('DataMapperException was not thrown');
        } catch (DataMapperException $dataMapperException) {
            $this->assertSame('1.id', $dataMapperException->getPath());
        }
    }

    public function testPathOfXml(): void
    {
        try {
            $this->dataMapper()->xml('<order><customer><id>abc</id></customer></order>', Order::class);
            $this->fail('DataMapperException was not thrown');
        } catch (DataMapperException $dataMapperException) {
            $this->assertSame('customer.id', $dataMapperException->getPath());
        }
    }

    public function testCompactXmlKeepsNullableObjects(): void
    {
        $return = $this->dataMapper()->xml('<order><customer><id>5</id></customer></order>', Order::class);

        $this->assertSame(5, $return->customer?->id);
    }

    public function testInvalidEnumValue(): void
    {
        $dataMapperException = $this->exception([
            'status' => 'unknown',
        ]);

        $this->assertSame('status', $dataMapperException->getPath());
        $this->assertSame("Invalid value 'unknown' for the enum MockClasses\Order\Status, allowed values: open, closed", $dataMapperException->getRawMessage());
    }

    public function testInvalidDateIsConverted(): void
    {
        $dataMapperException = $this->exception([
            'date' => 'nope',
        ]);

        $this->assertInstanceOf(DateMalformedStringException::class, $dataMapperException->getPrevious());
        $this->assertSame('date', $dataMapperException->getPath());
        $this->assertStringContainsString('Could not create an instance of DateTimeImmutable', $dataMapperException->getMessage());
    }

    public function testExceptionOfTheConstructorIsConverted(): void
    {
        $dataMapperException = $this->exception([
            'id' => -5,
        ], ConstructorValidation::class, ApproachEnum::CONSTRUCTOR);

        $this->assertInstanceOf(InvalidArgumentException::class, $dataMapperException->getPrevious());
        $this->assertSame('Could not create an instance of MockClasses\ConstructorValidation: The id must not be negative', $dataMapperException->getMessage());
    }

    public function testUninitializedPropertyOfAnObjectSourceIsConverted(): void
    {
        try {
            $this->dataMapper()->object(new UninitializedSource(), TypeString::class);
            $this->fail('DataMapperException was not thrown');
        } catch (DataMapperException $dataMapperException) {
            $this->assertStringContainsString('Could not read the values of ' . UninitializedSource::class, $dataMapperException->getMessage());
            $this->assertInstanceOf(Error::class, $dataMapperException->getPrevious());
        }
    }

    public function testExceptionOfASetterIsConverted(): void
    {
        $dataMapperException = $this->exception([
            'percent' => 150,
        ], Discount::class, ApproachEnum::SETTER);

        $this->assertInstanceOf(InvalidArgumentException::class, $dataMapperException->getPrevious());
        $this->assertSame('setPercent', $dataMapperException->getPath());
        $this->assertSame(
            'Could not call the method ' . Discount::class . '::setPercent(): A discount of more than 100 percent is not possible',
            $dataMapperException->getRawMessage(),
        );
    }

    public function testPathOfANestedSetter(): void
    {
        $dataMapperException = $this->exception([
            'fallback' => [
                'percent' => 'abc',
            ],
        ], Discount::class, ApproachEnum::SETTER);

        $this->assertSame('fallback.percent', $dataMapperException->getPath());
    }

    public function testPathOfANestedConstructorParameter(): void
    {
        $dataMapperException = $this->exception([
            'name' => 'root',
            'ort' => 'Köln',
            'item' => [
                'price' => 'free',
                'isAvailable' => true,
            ],
        ], RootConstructor::class, ApproachEnum::CONSTRUCTOR);

        $this->assertSame('item.price', $dataMapperException->getPath());
    }

    public function testClassMapToAnIncompatibleClassIsConverted(): void
    {
        $dataMapper = new DataMapper(new DataConfig(ApproachEnum::PROPERTY, classMap: [
            Customer::class => Item::class,
        ]));

        try {
            $dataMapper->array([
                'customer' => [
                    'sku' => 'A',
                ],
            ], Order::class);
            $this->fail('DataMapperException was not thrown');
        } catch (DataMapperException $dataMapperException) {
            $this->assertInstanceOf(TypeError::class, $dataMapperException->getPrevious());
            $this->assertSame('customer', $dataMapperException->getPath());
            $this->assertStringStartsWith('Could not set the property ' . Order::class . '::$customer', $dataMapperException->getRawMessage());
        }
    }

    public function testInterfaceWithoutClassMapIsRejected(): void
    {
        $this->expectException(DataMapperInvalidArgumentException::class);
        $this->expectExceptionMessage(RootInterface::class . ': interfaces are not allowed');

        $this->dataMapper()->array([
            'name' => 'root',
        ], RootInterface::class);
    }

    public function testUnknownTargetClassIsRejected(): void
    {
        $this->expectException(DataMapperInvalidArgumentException::class);
        $this->expectExceptionMessage('object Unknown\Target does not exist');

        /** @phpstan-ignore-next-line argument.type */
        $this->dataMapper()->array([
            'name' => 'root',
        ], 'Unknown\Target');
    }

    public function testJsonWithAScalarIsRejected(): void
    {
        $this->expectException(DataMapperInvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid Json decode return');

        $this->dataMapper()->json('5', Order::class);
    }

    public function testPathOfAnXmlList(): void
    {
        try {
            $this->dataMapper()->list()->xml('<orders><order><id>1</id></order><order><id>abc</id></order></orders>', Order::class);
            $this->fail('DataMapperException was not thrown');
        } catch (DataMapperException $dataMapperException) {
            $this->assertSame('1.id', $dataMapperException->getPath());
        }
    }

    public function testSerializedDateWithAnUnknownTimezoneIsConverted(): void
    {
        $dataMapperException = $this->exception([
            'date' => [
                'date' => '2026-12-24 10:00:00.000000',
                'timezone_type' => 3,
                'timezone' => 'Mars/Base',
            ],
        ]);

        $this->assertInstanceOf(Exception::class, $dataMapperException->getPrevious());
        $this->assertSame('date', $dataMapperException->getPath());
        $this->assertStringStartsWith('Could not create an instance of DateTimeImmutable', $dataMapperException->getRawMessage());
    }
}
