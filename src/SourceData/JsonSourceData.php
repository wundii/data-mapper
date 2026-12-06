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
final class JsonSourceData extends AbstractSourceData
{
    public const SOURCE_TYPE = SourceTypeEnum::JSON;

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

        if (! is_string($this->source)) {
            throw DataMapperException::error(sprintf('The %s source is not a string', $sourceTypeEnum->value));
        }

        $jsonArray = json_decode($this->source, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw DataMapperException::invalidArgument(sprintf('Invalid %s string', $sourceTypeEnum->value));
        }

        if (! is_array($jsonArray)) {
            throw DataMapperException::invalidArgument(sprintf('Invalid %s decode return', $sourceTypeEnum->value));
        }

        return new ArraySourceData(
            $this->dataConfig,
            $jsonArray,
            $this->objectOrClass,
            $this->rootElementTree,
            $this->forceInstance,
        );
    }
}
