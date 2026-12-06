<?php

declare(strict_types=1);

namespace Wundii\DataMapper;

use ReflectionException;
use Wundii\DataMapper\Dto\CsvDto;
use Wundii\DataMapper\Enum\SourceTypeEnum;
use Wundii\DataMapper\Exception\DataMapperException;
use Wundii\DataMapper\Factory\SourceDataFactory;
use Wundii\DataMapper\Interface\DataConfigInterface;

final readonly class ListMapper
{
    public function __construct(
        private DataConfigInterface $dataConfig = new DataConfig(),
    ) {
    }

    /**
     * @template T of object
     * @param mixed[] $source
     * @param class-string<T> $object
     * @param string[] $rootElementTree
     * @return array<int|string, T>
     * @throws DataMapperException|ReflectionException
     */
    public function array(
        array $source,
        string $object,
        array $rootElementTree = [],
    ): array {
        return $this->map(SourceTypeEnum::ARRAY, $source, $object, $rootElementTree);
    }

    /**
     * @template T of object
     * @param class-string<T> $object
     * @param string[] $rootElementTree
     * @return array<int|string, T>
     * @throws DataMapperException|ReflectionException
     */
    public function csv(
        string $source,
        string $object,
        array $rootElementTree = [],
        string $separator = CsvDto::DEFAULT_SEPARATOR,
        string $enclosure = CsvDto::DEFAULT_ENCLOSURE,
        string $escape = CsvDto::DEFAULT_ESCAPE,
        int $headerLine = CsvDto::DEFAULT_HEADER_LINE,
        int $firstLine = CsvDto::DEFAULT_FIRST_LINE,
    ): array {
        $csvDto = new CsvDto(
            $source,
            $separator,
            $enclosure,
            $escape,
            $headerLine,
            $firstLine,
        );

        return $this->map(SourceTypeEnum::CSV, $csvDto, $object, $rootElementTree);
    }

    /**
     * @template T of object
     * @param class-string<T> $object
     * @param string[] $rootElementTree
     * @return array<int|string, T>
     * @throws DataMapperException|ReflectionException
     */
    public function json(
        string $source,
        string $object,
        array $rootElementTree = [],
    ): array {
        return $this->map(SourceTypeEnum::JSON, $source, $object, $rootElementTree);
    }

    /**
     * @template T of object
     * @param class-string<T> $object
     * @param string[] $rootElementTree
     * @return array<int|string, T>
     * @throws DataMapperException|ReflectionException
     */
    public function neon(
        string $source,
        string $object,
        array $rootElementTree = [],
    ): array {
        return $this->map(SourceTypeEnum::NEON, $source, $object, $rootElementTree);
    }

    /**
     * @template T of object
     * @param array<int|string, mixed>|object $source // an array of objects or an object with the method toArray
     * @param class-string<T> $object
     * @param string[] $rootElementTree // only possible in conjunction with the method toArray
     * @return array<int|string, T>
     * @throws DataMapperException|ReflectionException
     */
    public function object(
        array|object $source,
        string $object,
        array $rootElementTree = [],
    ): array {
        return $this->map(SourceTypeEnum::OBJECT, $source, $object, $rootElementTree);
    }

    /**
     * @template T of object
     * @param class-string<T> $object
     * @param string[] $rootElementTree
     * @return array<int|string, T>
     * @throws DataMapperException|ReflectionException
     */
    public function xml(
        string $source,
        string $object,
        array $rootElementTree = [],
    ): array {
        return $this->map(SourceTypeEnum::XML, $source, $object, $rootElementTree);
    }

    /**
     * @template T of object
     * @param class-string<T> $object
     * @param string[] $rootElementTree
     * @return array<int|string, T>
     * @throws DataMapperException|ReflectionException
     */
    public function yaml(
        string $source,
        string $object,
        array $rootElementTree = [],
    ): array {
        return $this->map(SourceTypeEnum::YAML, $source, $object, $rootElementTree);
    }

    /**
     * @template T of object
     * @param string|array<int|string, mixed>|object $source
     * @param class-string<T> $object
     * @param string[] $rootElementTree
     * @return array<int|string, T>
     * @throws DataMapperException|ReflectionException
     */
    public function map(
        SourceTypeEnum $sourceTypeEnum,
        string|array|object $source,
        string $object,
        array $rootElementTree = [],
    ): array {
        return SourceDataFactory::create($sourceTypeEnum, $this->dataConfig, $source, $object, $rootElementTree)->resolveList();
    }
}
