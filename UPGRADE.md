# Upgrade from 1.x to 2.0

## Requirements
- PHP 8.3 or higher

## Lists are no longer detected automatically
A method of the `DataMapper` always returns exactly one object. Source data with a list of elements is
mapped via `list()`, which always returns an array of objects.

```php
// 1.x
$car = $dataMapper->json($json, Car::class);   // Car
$cars = $dataMapper->json($json, Car::class);  // Car[], depending on the source data

// 2.0
$car = $dataMapper->json($json, Car::class);           // Car
$cars = $dataMapper->list()->json($json, Car::class);  // array<int|string, Car>
```

- The keys of the source are preserved, an empty source returns an empty array.
- An element of the list that cannot be mapped throws a `DataMapperException` instead of being skipped.
- `forceInstance` and an object as target are only available for a single object.
- `DataMapper::csv()` was removed, a csv source is only available via `$dataMapper->list()->csv()`.
- `DataMapper::object()` only accepts an object as source, an array of objects is mapped via `$dataMapper->list()->object()`.

## The constructor approach calls the constructor
`ApproachEnum::CONSTRUCTOR` creates the object with `new` and named arguments, the logic inside the constructor is executed.

- A missing required parameter throws a `DataMapperException`.
- A missing parameter with a default value uses the default value, a missing nullable parameter is `null`.

## Strict mode
`DataConfig` has the new option `strict`, which is enabled by default. Values that cannot be converted into the target
type without loss throw a `DataMapperException`, e.g. `'abc'` or `33.33` for an `int`, `'maybe'` for a `bool`.
The eu and us notation of a `float` (`1.234,56`, `1,234.56`) is still converted.

```php
$dataConfig = new DataConfig(strict: false); // behaviour of 1.x: 'abc' => 0
```

## Exceptions
Every error during the mapping is a `Wundii\DataMapper\Exception\DataMapperException`, e.g. a `TypeError`, a `ValueError`,
an invalid date or an exception of a constructor or setter. The original error is available via `getPrevious()`.
The message contains the path to the faulty element, it is also available via `getPath()`.

## Types
- Union types are supported, e.g. `int|string`, `int|float|null`, `string|Foo`. In 1.x the value was always `null`.
- Backed enums are created by their value (also `string` enums with a numeric value), unit enums by the name of the case.
  An invalid value throws a `DataMapperException` with the allowed values.
- `list<T>`, `array<K, V>`, `non-empty-list<T>` and `iterable<T>` are supported in doc blocks, also with a description behind the type.
- `readonly` properties are initialized with `ApproachEnum::PROPERTY`.
- A nullable object without own text in a compact XML (`<a><b>1</b></a>`) is no longer `null`.

## Renamed methods
- `DataMapperException::Error()` is now `DataMapperException::error()`.
- `DataMapperException::InvalidArgument()` is now `DataMapperException::invalidArgument()`.

## Removed classes
- `Wundii\DataMapper\Resolver\DtoValueResolver` is removed, the value of a `ValueDtoInterface` is read directly via `getValue()`.

## New: converter
The attribute `#[DateTimeFormat('d.m.Y')]` creates a date from a fixed format, `#[Converter(MyConverter::class)]` uses an own
converter for a property, a setter or a constructor parameter. See the README for an example.

## Changed interfaces
- `DataConfigInterface::isStrict(): bool` was added.
- `SourceDataInterface::resolve()` returns one object, `SourceDataInterface::resolveList()` was added.
- `ElementDtoInterface::getUnionTypes(): array` and `ElementDtoInterface::getConverterAttribute(): ?ConverterAttributeInterface` were added.
- `DataTypeEnum::UNION` was added.
