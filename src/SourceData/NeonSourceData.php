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
final class NeonSourceData extends AbstractSourceData
{
    public const SOURCE_TYPE = SourceTypeEnum::NEON;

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

        if (! class_exists(\Nette\Neon\Neon::class)) {
            throw DataMapperException::error('You need the Package Repository nette/neon');
        }

        if (! is_string($this->source)) {
            throw DataMapperException::error(sprintf('The %s source is not a string', $sourceTypeEnum->value));
        }

        $neonArray = \Nette\Neon\Neon::decode($this->source);
        if (! is_array($neonArray)) {
            throw DataMapperException::invalidArgument(sprintf('Invalid %s decode return', $sourceTypeEnum->value));
        }

        return new ArraySourceData(
            $this->dataConfig,
            $neonArray,
            $this->objectOrClass,
            $this->rootElementTree,
            $this->forceInstance,
        );
    }
}
