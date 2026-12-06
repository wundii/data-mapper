<?php

declare(strict_types=1);

namespace Wundii\DataMapper;

use ReflectionException;
use Wundii\DataMapper\Enum\SourceTypeEnum;
use Wundii\DataMapper\Exception\DataMapperException;
use Wundii\DataMapper\Factory\SourceDataFactory;
use Wundii\DataMapper\Interface\DataConfigInterface;
use Wundii\DataMapper\Parser\AbstractReflectionParser;
use Wundii\DataMapper\SourceData\AbstractSourceData;

class DataMapper
{
    public function __construct(
        private ?DataConfigInterface $dataConfig = null,
    ) {
    }

    public function setDataConfig(DataConfigInterface $dataConfig): void
    {
        $this->dataConfig = $dataConfig;
    }

    public function list(): ListMapper
    {
        return new ListMapper($this->dataConfig ?? new DataConfig());
    }

    /**
     * Reset the static reflection caches. They grow with every mapped class and
     * are never invalidated, which matters in long running processes only.
     */
    public static function clearCaches(): void
    {
        AbstractReflectionParser::clearCache();
        AbstractSourceData::clearCache();
    }

    /**
     * @template T of object
     * @param mixed[] $source
     * @param class-string<T>|T $object
     * @param string[] $rootElementTree
     * @param bool $forceInstance // create a new instance, if no data can be found for the object
     * @return T
     * @throws DataMapperException|ReflectionException
     */
    public function array(
        array $source,
        string|object $object,
        array $rootElementTree = [],
        bool $forceInstance = false,
    ): object {
        return $this->map(SourceTypeEnum::ARRAY, $source, $object, $rootElementTree, $forceInstance);
    }

    /**
     * @template T of object
     * @param class-string<T>|T $object
     * @param string[] $rootElementTree
     * @param bool $forceInstance // create a new instance, if no data can be found for the object
     * @return T
     * @throws DataMapperException|ReflectionException
     */
    public function json(
        string $source,
        string|object $object,
        array $rootElementTree = [],
        bool $forceInstance = false,
    ): object {
        return $this->map(SourceTypeEnum::JSON, $source, $object, $rootElementTree, $forceInstance);
    }

    /**
     * @template T of object
     * @param class-string<T>|T $object
     * @param string[] $rootElementTree
     * @param bool $forceInstance // create a new instance, if no data can be found for the object
     * @return T
     * @throws DataMapperException|ReflectionException
     */
    public function neon(
        string $source,
        string|object $object,
        array $rootElementTree = [],
        bool $forceInstance = false,
    ): object {
        return $this->map(SourceTypeEnum::NEON, $source, $object, $rootElementTree, $forceInstance);
    }

    /**
     * @template T of object
     * @param class-string<T>|T $object
     * @param string[] $rootElementTree // only possible in conjunction with the method toArray
     * @param bool $forceInstance // create a new instance, if no data can be found for the object
     * @return T
     * @throws DataMapperException|ReflectionException
     */
    public function object(
        object $source,
        string|object $object,
        array $rootElementTree = [],
        bool $forceInstance = false,
    ): object {
        return $this->map(SourceTypeEnum::OBJECT, $source, $object, $rootElementTree, $forceInstance);
    }

    /**
     * @template T of object
     * @param class-string<T>|T $object
     * @param string[] $rootElementTree
     * @param bool $forceInstance // create a new instance, if no data can be found for the object
     * @return T
     * @throws DataMapperException|ReflectionException
     */
    public function xml(
        string $source,
        string|object $object,
        array $rootElementTree = [],
        bool $forceInstance = false,
    ): object {
        return $this->map(SourceTypeEnum::XML, $source, $object, $rootElementTree, $forceInstance);
    }

    /**
     * @template T of object
     * @param class-string<T>|T $object
     * @param string[] $rootElementTree
     * @param bool $forceInstance // create a new instance, if no data can be found for the object
     * @return T
     * @throws DataMapperException|ReflectionException
     */
    public function yaml(
        string $source,
        string|object $object,
        array $rootElementTree = [],
        bool $forceInstance = false,
    ): object {
        return $this->map(SourceTypeEnum::YAML, $source, $object, $rootElementTree, $forceInstance);
    }

    /**
     * @template T of object
     * @param string|array<mixed>|object $source
     * @param class-string<T>|T $object
     * @param string[] $rootElementTree
     * @param bool $forceInstance // create a new instance, if no data can be found for the object
     * @return T
     * @throws DataMapperException|ReflectionException
     */
    public function map(
        SourceTypeEnum $sourceTypeEnum,
        string|array|object $source,
        string|object $object,
        array $rootElementTree = [],
        bool $forceInstance = false,
    ): object {
        if (! $this->dataConfig instanceof DataConfigInterface) {
            $this->dataConfig = new DataConfig();
        }

        return SourceDataFactory::create($sourceTypeEnum, $this->dataConfig, $source, $object, $rootElementTree, $forceInstance)->resolve();
    }
}
