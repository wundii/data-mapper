<?php

declare(strict_types=1);

namespace Wundii\DataMapper\Factory;

use Wundii\DataMapper\Enum\SourceTypeEnum;
use Wundii\DataMapper\Interface\DataConfigInterface;
use Wundii\DataMapper\Interface\SourceDataInterface;
use Wundii\DataMapper\SourceData\ArraySourceData;
use Wundii\DataMapper\SourceData\CsvSourceData;
use Wundii\DataMapper\SourceData\JsonSourceData;
use Wundii\DataMapper\SourceData\NeonSourceData;
use Wundii\DataMapper\SourceData\ObjectSourceData;
use Wundii\DataMapper\SourceData\XmlSourceData;
use Wundii\DataMapper\SourceData\YamlSourceData;

final class SourceDataFactory
{
    /**
     * @template T of object
     * @param string|array<int|string, mixed>|object $source
     * @param class-string<T>|T $object
     * @param string[] $rootElementTree
     * @return SourceDataInterface<T>
     */
    public static function create(
        SourceTypeEnum $sourceTypeEnum,
        DataConfigInterface $dataConfig,
        string|array|object $source,
        string|object $object,
        array $rootElementTree = [],
        bool $forceInstance = false,
    ): SourceDataInterface {
        return match ($sourceTypeEnum) {
            SourceTypeEnum::ARRAY => new ArraySourceData($dataConfig, $source, $object, $rootElementTree, $forceInstance),
            SourceTypeEnum::CSV => new CsvSourceData($dataConfig, $source, $object, $rootElementTree, $forceInstance),
            SourceTypeEnum::JSON => new JsonSourceData($dataConfig, $source, $object, $rootElementTree, $forceInstance),
            SourceTypeEnum::NEON => new NeonSourceData($dataConfig, $source, $object, $rootElementTree, $forceInstance),
            SourceTypeEnum::OBJECT => new ObjectSourceData($dataConfig, $source, $object, $rootElementTree, $forceInstance),
            SourceTypeEnum::XML => new XmlSourceData($dataConfig, $source, $object, $rootElementTree, $forceInstance),
            SourceTypeEnum::YAML => new YamlSourceData($dataConfig, $source, $object, $rootElementTree, $forceInstance),
        };
    }
}
