<?php

declare(strict_types=1);

namespace Wundii\DataMapper\SourceData;

use Override;
use ReflectionException;
use Wundii\DataMapper\Enum\SourceTypeEnum;
use Wundii\DataMapper\Exception\DataMapperException;

/**
 * @template T of object
 * @extends AbstractSourceData<T>
 */
final class YamlSourceData extends AbstractSourceData
{
    public const SOURCE_TYPE = SourceTypeEnum::YAML;

    /**
     * @return T
     * @throws DataMapperException|ReflectionException
     */
    #[Override]
    public function resolve(): object
    {
        return $this->arraySourceData()->resolve(self::SOURCE_TYPE);
    }

    /**
     * @return array<int|string, T>
     * @throws DataMapperException|ReflectionException
     */
    #[Override]
    public function resolveList(): array
    {
        return $this->arraySourceData()->resolveList(self::SOURCE_TYPE);
    }

    /**
     * @return ArraySourceData<T>
     * @throws DataMapperException
     */
    private function arraySourceData(): ArraySourceData
    {
        $sourceTypeEnum = self::SOURCE_TYPE;

        if (! function_exists('yaml_parse')) {
            throw DataMapperException::error('You must enable yaml extension from php');
        }

        if (! is_string($this->source)) {
            throw DataMapperException::error(sprintf('The %s source is not a string', $sourceTypeEnum->value));
        }

        $yamlArray = yaml_parse($this->source);
        if (! is_array($yamlArray)) {
            throw DataMapperException::invalidArgument(sprintf('Invalid %s decode return', $sourceTypeEnum->value));
        }

        return new ArraySourceData(
            $this->dataConfig,
            $yamlArray,
            $this->objectOrClass,
            $this->rootElementTree,
            $this->forceInstance,
        );
    }
}
