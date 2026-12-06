<?php

declare(strict_types=1);

namespace Integration;

use DateTime;
use DateTimeImmutable;
use InvalidArgumentException;
use MockClasses\Converter\Invoice;
use MockClasses\Converter\InvoiceSource;
use MockClasses\Converter\MisplacedDateFormat;
use MockClasses\Order\Customer;
use PHPUnit\Framework\TestCase;
use Wundii\DataMapper\DataConfig;
use Wundii\DataMapper\DataMapper;
use Wundii\DataMapper\Enum\ApproachEnum;
use Wundii\DataMapper\Exception\DataMapperException;

class ConverterTest extends TestCase
{
    private function dataMapper(ApproachEnum $approachEnum = ApproachEnum::PROPERTY): DataMapper
    {
        return new DataMapper(new DataConfig($approachEnum, classMap: [
            \DateTimeInterface::class => DateTime::class,
        ]));
    }

    public function testDateTimeFormat(): void
    {
        $return = $this->dataMapper()->array([
            'date' => '24.12.2026',
            'paidAt' => '24.12.2026 18:30',
        ], Invoice::class);

        $this->assertEquals(new DateTimeImmutable('2026-12-24 00:00:00'), $return->date);
        $this->assertInstanceOf(DateTime::class, $return->paidAt);
        $this->assertSame('2026-12-24T18:30:00+01:00', $return->paidAt->format(DATE_ATOM));
    }

    public function testDateTimeFormatUsesTheClassMapForAnInterface(): void
    {
        $return = $this->dataMapper()->array([
            'dueDate' => '2026-12-24',
        ], Invoice::class);

        $this->assertInstanceOf(DateTime::class, $return->dueDate);
        $this->assertSame('2026-12-24', $return->dueDate->format('Y-m-d'));
    }

    public function testNullableTargetStaysNullForAnEmptyValue(): void
    {
        $return = $this->dataMapper()->array([
            'date' => '',
            'paidAt' => null,
        ], Invoice::class);

        $this->assertNull($return->date);
        $this->assertNull($return->paidAt);
    }

    public function testConstructorParameter(): void
    {
        $return = $this->dataMapper(ApproachEnum::CONSTRUCTOR)->array([
            'createdAt' => '24.12.2026',
        ], Invoice::class);

        $this->assertSame('2026-12-24', $return->createdAt?->format('Y-m-d'));
    }

    public function testSetter(): void
    {
        $return = $this->dataMapper(ApproachEnum::SETTER)->array([
            'shippedAt' => '24.12.2026',
        ], Invoice::class);

        $this->assertSame('2026-12-24', $return->getShippedAt()?->format('Y-m-d'));
    }

    public function testXml(): void
    {
        $return = $this->dataMapper()->xml('<invoice><date>24.12.2026</date><cents>12,34 €</cents></invoice>', Invoice::class);

        $this->assertSame('2026-12-24', $return->date?->format('Y-m-d'));
        $this->assertSame(1234, $return->cents);
    }

    public function testCustomConverter(): void
    {
        $return = $this->dataMapper()->array([
            'cents' => '12,34 €',
        ], Invoice::class);

        $this->assertSame(1234, $return->cents);
    }

    public function testInvalidDate(): void
    {
        $this->expectException(DataMapperException::class);
        $this->expectExceptionMessage("Invalid date '2026-12-24' for the format d.m.Y (path: date)");

        $this->dataMapper()->array([
            'date' => '2026-12-24',
        ], Invoice::class);
    }

    public function testDateWhichDoesNotExist(): void
    {
        $this->expectException(DataMapperException::class);
        $this->expectExceptionMessage("Invalid date '31.02.2026' for the format d.m.Y");

        $this->dataMapper()->array([
            'date' => '31.02.2026',
        ], Invoice::class);
    }

    public function testExceptionOfACustomConverterIsConverted(): void
    {
        try {
            $this->dataMapper()->array([
                'cents' => 'free',
            ], Invoice::class);
            $this->fail('DataMapperException was not thrown');
        } catch (DataMapperException $dataMapperException) {
            $this->assertInstanceOf(InvalidArgumentException::class, $dataMapperException->getPrevious());
            $this->assertSame('cents', $dataMapperException->getPath());
        }
    }

    public function testObjectSource(): void
    {
        $return = $this->dataMapper()->object(new InvoiceSource('24.12.2026', '12,34 €'), Invoice::class);

        $this->assertSame('2026-12-24', $return->date?->format('Y-m-d'));
        $this->assertSame(1234, $return->cents);
        $this->assertNull($return->paidAt);
    }

    public function testOwnAttributeWithOptions(): void
    {
        $return = $this->dataMapper()->array([
            'tags' => 'urgent;paid;export',
        ], Invoice::class);

        $this->assertSame(['urgent', 'paid', 'export'], $return->tags);
    }

    public function testConverterReceivesAStructureOfTheSource(): void
    {
        $return = $this->dataMapper()->json('{"position": {"lat": 52.52, "lng": 13.4}}', Invoice::class);

        $this->assertSame('52.52,13.4', $return->position);
    }

    public function testConverterIsUsedForEveryElementOfAList(): void
    {
        $return = $this->dataMapper()->list()->array([
            [
                'date' => '24.12.2026',
            ],
            [
                'date' => '31.12.2026',
            ],
        ], Invoice::class);

        $this->assertSame(['2026-12-24', '2026-12-31'], array_map(
            static fn (Invoice $invoice): ?string => $invoice->date?->format('Y-m-d'),
            $return,
        ));
    }

    public function testInvalidElementOfAListReportsThePath(): void
    {
        $this->expectException(DataMapperException::class);
        $this->expectExceptionMessage('(path: 1.date)');

        $this->dataMapper()->list()->array([
            [
                'date' => '24.12.2026',
            ],
            [
                'date' => 'tomorrow',
            ],
        ], Invoice::class);
    }

    public function testDateTimeFormatOnATargetWhichIsNoDateIsRejected(): void
    {
        $this->expectException(DataMapperException::class);
        $this->expectExceptionMessage('The target type ' . Customer::class . ' is not a DateTime or DateTimeImmutable (path: customer)');

        $this->dataMapper()->array([
            'customer' => '24.12.2026',
        ], MisplacedDateFormat::class);
    }

    public function testDateTimeFormatRejectsAStructure(): void
    {
        $this->expectException(DataMapperException::class);
        $this->expectExceptionMessage('Expected a string for the date format d.m.Y, got array (path: date)');

        $this->dataMapper()->array([
            'date' => [
                'day' => 24,
                'month' => 12,
            ],
        ], Invoice::class);
    }
}
