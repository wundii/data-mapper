<?php

declare(strict_types=1);

namespace Integration;

use DateMalformedStringException;
use Error;
use Integration\Objects\Types\TypeString;
use InvalidArgumentException;
use MockClasses\ConstructorValidation;
use MockClasses\Order\Order;
use MockClasses\UninitializedSource;
use PHPUnit\Framework\TestCase;
use Wundii\DataMapper\DataConfig;
use Wundii\DataMapper\DataMapper;
use Wundii\DataMapper\Enum\ApproachEnum;
use Wundii\DataMapper\Exception\DataMapperException;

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
}
