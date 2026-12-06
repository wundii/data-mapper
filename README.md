<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/wundii/data-mapper/refs/heads/main/assets/data-mapper-dark.png">
    <source media="(prefers-color-scheme: light)" srcset="https://raw.githubusercontent.com/wundii/data-mapper/refs/heads/main/assets/data-mapper-light.png">
    <img src="https://raw.githubusercontent.com/wundii/data-mapper/refs/heads/main/assets/data-mapper-light.png" alt="wundii/data-mapper" style="width: 100%; max-width: 600px; height: auto;">
  </picture>
</p>

[![PHP-Tests](https://img.shields.io/github/actions/workflow/status/wundii/data-mapper/code_quality.yml?branch=main&style=for-the-badge)](https://github.com/wundii/data-mapper/actions/workflows/code_quality.yml)
[![PHPStan](https://img.shields.io/badge/PHPStan-level%2010-brightgreen.svg?style=for-the-badge)](https://phpstan.org/)
![VERSION](https://img.shields.io/packagist/v/wundii/data-mapper?style=for-the-badge)
[![PHP](https://img.shields.io/packagist/php-v/wundii/data-mapper?style=for-the-badge)](https://www.php.net/)
[![Rector](https://img.shields.io/badge/Rector-8.3-blue.svg?style=for-the-badge)](https://getrector.com)
[![ECS](https://img.shields.io/badge/ECS-check-blue.svg?style=for-the-badge)](https://tomasvotruba.com/blog/zen-config-in-ecs)
[![PHPUnit](https://img.shields.io/badge/PHP--Unit-check-blue.svg?style=for-the-badge)](https://phpunit.org)
[![codecov](https://img.shields.io/codecov/c/github/wundii/data-mapper/main?token=TNC2MM0MWS&style=for-the-badge)](https://codecov.io/github/wundii/data-mapper)
[![Downloads](https://img.shields.io/packagist/dt/wundii/data-mapper.svg?style=for-the-badge)](https://packagist.org/packages/wundii/data-mapper)

This library is an extremely fast and strictly typed object mapper built for modern PHP (8.3+). It seamlessly transforms data from formats like CSV, JSON, NEON, XML, YAML, arrays, and standard objects into well-structured PHP objects.

Ideal for developers who need reliable and efficient data mapping without sacrificing code quality or modern best practices.

## Features
- Mapping source data into objects
- Mapping source data with a list of elements into a list of objects via `list()`
- Initialize object via constructor, properties or methods
- Map nested objects, arrays of objects
- Class mapping for interfaces or other classes
- Custom root element for starting with the source data
- Auto-casting for `float` types (eu to us decimal separator)
- Strict mode (default): values that cannot be converted without loss throw an exception
- Target alias via Attribute for properties and methods
- Date format and custom converters via Attribute for properties, methods and constructor parameters
- Automatic data sorting for constructor parameters
- One exception type with the path to the faulty element, e.g. `orders.0.customer.id`

## Supported Types
- `null`
- `bool`|`?bool`
- `int`|`?int`
- `float`|`?float`
- `string`|`?string`
- `array`
  - `int[]`
  - `float[]`
  - `string[]`
  - `object[]`
  - `list<T>`, `array<K, V>`, `non-empty-list<T>`, `iterable<T>`
- `object`|`?object`
- `enum`|`?enum` (backed enums by value, unit enums by case name)
- union types, e.g. `int|string`, `int|float|null`, `string|object`
- `readonly` properties and classes

## Supported Formats
optional formats are marked with an asterisk `*`
- `array`
- `csv` (only as list)
- `json`
- `neon`*
- `object`
  - `public property`
  - `public getters`
  - `method toArray()`
  - `attribute SourceData('...')`
- `xml`
- `yaml`*

## Installation
Require the bundle and its dependencies with composer:

```bash
composer require wundii/data-mapper
```

### Installations for frameworks
- [Laravel Package](https://github.com/wundii/data-mapper-laravel-package)
- [Symfony Bundle](https://github.com/wundii/data-mapper-symfony-bundle)

## Usage
### Minimal usage
```php
use Wundii\DataMapper\DataMapper;

/**
 * DataConfig default settings
 * - ApproachEnum::SETTER - will use the setter methods to map the data
 * - AccessibleEnum::PUBLIC - will use only public properties/methods
 * - classMap = [] - will not map any classes
 * - strict = true - values that cannot be converted without loss throw an exception
 */

$dataMapper = new DataMapper();

$testClass = $dataMapper->array($array, TestClass::class);
$testClass = $dataMapper->json($json, TestClass::class);
$testClass = $dataMapper->neon($neon, TestClass::class);
$testClass = $dataMapper->object($object, TestClass::class);
$testClass = $dataMapper->xml($xml, TestClass::class);
$testClass = $dataMapper->yaml($yaml, TestClass::class);
```

### Lists
A method of the data mapper always returns one object. Use `list()` for source data with a list of elements,
it always returns an array of objects and preserves the keys of the source. The csv source is only available as list.
```php
$testClasses = $dataMapper->list()->array($array, TestClass::class);
$testClasses = $dataMapper->list()->csv($csvFileOrContent, TestClass::class);
$testClasses = $dataMapper->list()->json($json, TestClass::class);
$testClasses = $dataMapper->list()->neon($neon, TestClass::class);
$testClasses = $dataMapper->list()->object($arrayOfObjects, TestClass::class);
$testClasses = $dataMapper->list()->xml($xml, TestClass::class);
$testClasses = $dataMapper->list()->yaml($yaml, TestClass::class);
```

### Usage with custom configuration
```php
use Wundii\DataMapper\DataConfig;
use Wundii\DataMapper\DataMapper;
use Wundii\DataMapper\Enum\ApproachEnum;

$dataConfig = new DataConfig(
        approachEnum: ApproachEnum::PROPERTY,
        classMap: [
            DateTimeInterface::class => DateTime::class,
        ],
        strict: false, // 'abc' => 0 instead of an exception
    );
$dataMapper = new DataMapper($dataConfig);

$testClass = $dataMapper->json($json, TestClass::class);
$testClasses = $dataMapper->list()->json($json, TestClass::class);
```

### Converter
A converter creates the value of a single target, e.g. a date in a fixed format or a value object.
```php
use Wundii\DataMapper\Attribute\Converter;
use Wundii\DataMapper\Attribute\DateTimeFormat;
use Wundii\DataMapper\Interface\ConverterAttributeInterface;
use Wundii\DataMapper\Interface\ConverterInterface;

final class Invoice
{
    #[DateTimeFormat('d.m.Y', 'Europe/Berlin')]
    public ?DateTimeImmutable $date = null;

    #[Converter(CentConverter::class)]
    public int $cents = 0;
}

final class CentConverter implements ConverterInterface
{
    public function convert(mixed $value, ConverterAttributeInterface $converterAttribute, ?string $targetType): int
    {
        return (int) round((float) str_replace(',', '.', (string) $value) * 100);
    }
}
```
An own attribute with options is possible by implementing the `ConverterAttributeInterface`, see `DateTimeFormat`.

### Error handling
Every error during the mapping is a `DataMapperException`, the original error is available via `getPrevious()`.
```php
use Wundii\DataMapper\Exception\DataMapperException;

try {
    $order = $dataMapper->json($json, Order::class);
} catch (DataMapperException $exception) {
    $exception->getMessage();    // Expected value of type int for the target id, got string 'abc' (path: items.1.id)
    $exception->getPath();       // items.1.id
    $exception->getRawMessage(); // Expected value of type int for the target id, got string 'abc'
}
```

### Upgrade
See [UPGRADE.md](UPGRADE.md) for the changes from 1.x to 2.0.
