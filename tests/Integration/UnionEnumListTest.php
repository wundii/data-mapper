<?php

declare(strict_types=1);

namespace Integration;

use DateTimeImmutable;
use MockClasses\Order\Cart;
use MockClasses\Order\CartItem;
use MockClasses\Order\Customer;
use MockClasses\Order\Item;
use MockClasses\Order\Reminder;
use MockClasses\Order\Status;
use MockClasses\TestEnum;
use MockClasses\TestIntEnum;
use MockClasses\TestNumericStringEnum;
use MockClasses\UnionTypes;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Wundii\DataMapper\DataConfig;
use Wundii\DataMapper\DataMapper;
use Wundii\DataMapper\Enum\ApproachEnum;
use Wundii\DataMapper\Exception\DataMapperException;

class UnionEnumListTest extends TestCase
{
    public function dataMapper(): DataMapper
    {
        return new DataMapper(new DataConfig(ApproachEnum::PROPERTY));
    }

    /**
     * @return array<string, array{string, mixed, mixed}>
     */
    public static function unionValues(): array
    {
        return [
            'int|string with int' => ['intString', 5, 5],
            'int|string with string' => ['intString', 'five', 'five'],
            'int|string with numeric string stays string' => ['intString', '5', '5'],
            'int|float with int' => ['intFloat', 5, 5],
            'int|float with float' => ['intFloat', 5.5, 5.5],
            'int|float with int string' => ['intFloat', '5', 5],
            'int|float with float string' => ['intFloat', '5,5', 5.5],
            'int|float|null with null' => ['nullable', null, null],
            'int|float|null with float' => ['nullable', 1.5, 1.5],
            'bool|int with bool' => ['boolInt', true, true],
            'bool|int with int' => ['boolInt', 7, 7],
            'bool|int with bool string' => ['boolInt', 'yes', true],
            'string|object with string' => ['stringObject', 'hello', 'hello'],
            'array|string with string' => ['arrayString', 'hello', 'hello'],
            'string|enum with string' => ['stringEnum', 'open', 'open'],
        ];
    }

    #[DataProvider('unionValues')]
    public function testUnionTypes(string $property, mixed $value, mixed $expected): void
    {
        $return = $this->dataMapper()->array([
            $property => $value,
        ], UnionTypes::class);

        $this->assertSame($expected, $return->{$property});
    }

    public function testUnionTypeWithObject(): void
    {
        $return = $this->dataMapper()->array([
            'stringObject' => [
                'id' => 5,
                'name' => 'Ripley',
            ],
        ], UnionTypes::class);

        $this->assertInstanceOf(Customer::class, $return->stringObject);
        $this->assertSame('Ripley', $return->stringObject->name);
    }

    public function testUnionTypeWithArrayOfObjects(): void
    {
        $return = $this->dataMapper()->array([
            'arrayString' => [
                [
                    'sku' => 'A',
                ],
            ],
        ], UnionTypes::class);

        $this->assertIsArray($return->arrayString);
        $this->assertInstanceOf(Item::class, $return->arrayString[0]);
    }

    public function testUnionTypeXml(): void
    {
        $return = $this->dataMapper()->xml(
            '<root><intFloat>5</intFloat><stringObject><name>Ripley</name></stringObject><intString>abc</intString></root>',
            UnionTypes::class,
        );

        $this->assertSame(5, $return->intFloat);
        $this->assertSame('abc', $return->intString);
        $this->assertInstanceOf(Customer::class, $return->stringObject);
    }

    public function testUnionTypeObject(): void
    {
        $source = new UnionTypes();
        $source->intString = 'abc';
        $source->intFloat = 1.5;
        $source->boolInt = true;

        $return = $this->dataMapper()->object($source, UnionTypes::class);

        $this->assertSame('abc', $return->intString);
        $this->assertSame(1.5, $return->intFloat);
        $this->assertTrue($return->boolInt);
    }

    public function testUnionTypeMismatch(): void
    {
        $this->expectException(DataMapperException::class);
        $this->expectExceptionMessage('The value of type string does not match the union type int|float for the target intFloat (path: intFloat)');

        $this->dataMapper()->array([
            'intFloat' => 'abc',
        ], UnionTypes::class);
    }

    public function testEnums(): void
    {
        $return = $this->dataMapper()->array([
            'unitEnum' => 'TWO',
            'intEnum' => '2',
            'numericStringEnum' => '1',
            'enums' => ['open', 'closed'],
        ], UnionTypes::class);

        $this->assertSame(TestEnum::TWO, $return->unitEnum);
        $this->assertSame(TestIntEnum::TWO, $return->intEnum);
        $this->assertSame(TestNumericStringEnum::ONE, $return->numericStringEnum);
        $this->assertSame([Status::OPEN, Status::CLOSED], $return->enums);
    }

    public function testEnumWithNativeValues(): void
    {
        $return = $this->dataMapper()->json('{"intEnum":1,"numericStringEnum":2}', UnionTypes::class);

        $this->assertSame(TestIntEnum::ONE, $return->intEnum);
        $this->assertSame(TestNumericStringEnum::TWO, $return->numericStringEnum);
    }

    public function testInvalidUnitEnum(): void
    {
        $this->expectException(DataMapperException::class);
        $this->expectExceptionMessage("Invalid value 'FOUR' for the enum MockClasses\TestEnum, allowed values: ONE, TWO, THREE (path: unitEnum)");

        $this->dataMapper()->array([
            'unitEnum' => 'FOUR',
        ], UnionTypes::class);
    }

    public function testInvalidIntEnum(): void
    {
        $this->expectException(DataMapperException::class);
        $this->expectExceptionMessage("Invalid value 'abc' for the enum MockClasses\TestIntEnum, allowed values: 1, 2");

        $this->dataMapper()->array([
            'intEnum' => 'abc',
        ], UnionTypes::class);
    }

    public function testGenericLists(): void
    {
        $return = $this->dataMapper()->array([
            'list' => [
                [
                    'sku' => 'A',
                    'price' => 1.5,
                ],
            ],
            'map' => [
                'B' => [
                    'sku' => 'B',
                ],
            ],
            'ints' => ['1', 2],
        ], UnionTypes::class);

        $this->assertInstanceOf(Item::class, $return->list[0]);
        $this->assertSame(1.5, $return->list[0]->price);
        $this->assertInstanceOf(Item::class, $return->map['B']);
        $this->assertSame([1, 2], $return->ints);
    }

    /**
     * @param CartItem[] $items
     * @return string[]
     */
    private function skus(array $items): array
    {
        return array_map(static fn (CartItem $cartItem): string => $cartItem->getSku(), $items);
    }

    public function testSetterForOneElementOrAListWithRepeatedXmlElements(): void
    {
        $xml = '<cart><items><sku>A-1</sku></items><items><sku>B-2</sku></items></cart>';

        $return = (new DataMapper(new DataConfig(ApproachEnum::SETTER)))->xml($xml, Cart::class);

        $this->assertSame(['A-1', 'B-2'], $this->skus($return->getItems()));
    }

    public function testSetterForOneElementOrAListWithAList(): void
    {
        $return = (new DataMapper(new DataConfig(ApproachEnum::SETTER)))->array([
            'items' => [[
                'sku' => 'A-1',
            ], [
                'sku' => 'B-2',
            ]],
        ], Cart::class);

        $this->assertSame(['A-1', 'B-2'], $this->skus($return->getItems()));
    }

    public function testSetterForOneElementOrAListWithOneElement(): void
    {
        $return = (new DataMapper(new DataConfig(ApproachEnum::SETTER)))->json('{"items": {"sku": "A-1"}}', Cart::class);

        $this->assertSame(['A-1'], $this->skus($return->getItems()));
    }

    public function testUnionOfScalarAndDateTakesTheDateForAString(): void
    {
        $return = $this->dataMapper()->array([
            'dueAt' => '2026-12-24 10:00:00',
        ], Reminder::class);

        $this->assertInstanceOf(DateTimeImmutable::class, $return->dueAt);
        $this->assertSame('2026-12-24 10:00', $return->dueAt->format('Y-m-d H:i'));
    }

    public function testUnionOfScalarAndDateKeepsTheScalar(): void
    {
        $return = $this->dataMapper()->array([
            'dueAt' => 14,
        ], Reminder::class);

        $this->assertSame(14, $return->dueAt);
    }

    public function testDocBlockOfTheConstructorIsUsedForPromotedProperties(): void
    {
        $return = $this->dataMapper()->array([
            'items' => [
                [
                    'sku' => 'A',
                    'price' => '1.5',
                ],
            ],
        ], Reminder::class);

        $this->assertContainsOnlyInstancesOf(Item::class, $return->items);
        $this->assertSame(1.5, $return->items[0]->price);
    }
}
