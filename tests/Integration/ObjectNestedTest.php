<?php

declare(strict_types=1);

namespace Integration;

use MockClasses\ObjectSource\Address;
use MockClasses\ObjectSource\AddressExport;
use MockClasses\ObjectSource\CustomerCollection;
use MockClasses\ObjectSource\Parcel;
use MockClasses\ObjectSource\ParcelExport;
use MockClasses\ObjectSource\Shipment;
use MockClasses\ObjectSource\ShipmentExport;
use MockClasses\Order\Customer;
use MockClasses\Order\Status;
use PHPUnit\Framework\TestCase;
use stdClass;
use Wundii\DataMapper\DataConfig;
use Wundii\DataMapper\DataMapper;
use Wundii\DataMapper\Enum\ApproachEnum;
use Wundii\DataMapper\Exception\DataMapperException;

class ObjectNestedTest extends TestCase
{
    private function dataMapper(): DataMapper
    {
        return new DataMapper(new DataConfig(ApproachEnum::PROPERTY));
    }

    private function exception(callable $mapping): DataMapperException
    {
        try {
            $mapping();
        } catch (DataMapperException $dataMapperException) {
            return $dataMapperException;
        }

        $this->fail('DataMapperException was not thrown');
    }

    public function testNestedObjectListAndEnumOfTheSourceAreMapped(): void
    {
        $shipment = new Shipment(
            'S-1',
            new Address('Köln', '50667'),
            [new Parcel('1.5'), new Parcel('2')],
            Status::OPEN,
        );

        $return = $this->dataMapper()->object($shipment, ShipmentExport::class);

        $this->assertSame('S-1', $return->number);
        $this->assertInstanceOf(AddressExport::class, $return->address);
        $this->assertSame('Köln', $return->address->city);
        $this->assertSame(50667, $return->address->zip);
        $this->assertContainsOnlyInstancesOf(ParcelExport::class, $return->parcels);
        $this->assertSame([1.5, 2.0], array_map(static fn (ParcelExport $parcelExport): float => $parcelExport->weight, $return->parcels));
        $this->assertSame(Status::OPEN, $return->status);
    }

    public function testMissingNestedValuesOfTheSourceStayNull(): void
    {
        $return = $this->dataMapper()->object(new Shipment('S-1'), ShipmentExport::class);

        $this->assertNull($return->address);
        $this->assertSame([], $return->parcels);
        $this->assertNull($return->status);
    }

    public function testInvalidValueOfANestedObjectReportsThePath(): void
    {
        $dataMapperException = $this->exception(
            fn (): object => $this->dataMapper()->object(new Shipment('S-1', new Address('Köln', 'abc')), ShipmentExport::class),
        );

        $this->assertSame('address.zip', $dataMapperException->getPath());
    }

    public function testInvalidValueOfAListElementReportsItsIndex(): void
    {
        $dataMapperException = $this->exception(
            fn (): object => $this->dataMapper()->object(new Shipment('S-1', null, [new Parcel('1'), new Parcel('heavy')]), ShipmentExport::class),
        );

        $this->assertSame('parcels.1.weight', $dataMapperException->getPath());
    }

    public function testListOfObjectsRejectsAScalarElement(): void
    {
        $dataMapperException = $this->exception(
            fn (): object => $this->dataMapper()->object(new Shipment('S-1', null, ['1.5']), ShipmentExport::class),
        );

        $this->assertSame('parcels', $dataMapperException->getPath());
        $this->assertSame('Element array invalid object type for parcels', $dataMapperException->getRawMessage());
    }

    public function testInvalidSourceOfAListReportsItsKey(): void
    {
        $dataMapperException = $this->exception(
            fn (): array => $this->dataMapper()->list()->object([
                'first' => new Shipment('S-1'),
                'second' => new Shipment('S-2', new Address('Köln', 'abc')),
            ], ShipmentExport::class),
        );

        $this->assertSame('second.address.zip', $dataMapperException->getPath());
    }

    public function testSourceWithoutMatchingDataThrows(): void
    {
        $this->expectException(DataMapperException::class);
        $this->expectExceptionMessage('could not create an instance of ' . ShipmentExport::class);

        $this->dataMapper()->object(new stdClass(), ShipmentExport::class);
    }

    public function testSourceWithoutMatchingDataReturnsAnEmptyInstanceIfForced(): void
    {
        $return = $this->dataMapper()->object(new stdClass(), ShipmentExport::class, forceInstance: true);

        $this->assertEquals(new ShipmentExport(), $return);
    }

    public function testListFromACollectionWithToArray(): void
    {
        $customerCollection = new CustomerCollection([
            'a' => [
                'id' => 1,
                'name' => 'Ada',
            ],
            'b' => [
                'id' => 2,
                'name' => 'Bob',
            ],
        ]);

        $return = $this->dataMapper()->list()->object($customerCollection, Customer::class);

        $this->assertSame(['a', 'b'], array_keys($return));
        $this->assertContainsOnlyInstancesOf(Customer::class, $return);
        $this->assertSame('Bob', $return['b']->name);
    }

    public function testListFromAnObjectWithoutToArrayThrows(): void
    {
        $this->expectException(DataMapperException::class);
        $this->expectExceptionMessage('must be an array of objects or an object with the method toArray');

        $this->dataMapper()->list()->object(new Customer(), Customer::class);
    }
}
