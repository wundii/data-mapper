<?php

declare(strict_types=1);

namespace Wundii\DataMapper;

use Wundii\DataMapper\Enum\AccessibleEnum;
use Wundii\DataMapper\Enum\ApproachEnum;
use Wundii\DataMapper\Exception\DataMapperException;
use Wundii\DataMapper\Interface\DataConfigInterface;

final readonly class DataConfig implements DataConfigInterface
{
    /**
     * @param string[] $classMap
     */
    public function __construct(
        private ApproachEnum $approachEnum = ApproachEnum::SETTER,
        private AccessibleEnum $accessibleEnum = AccessibleEnum::PUBLIC,
        private array $classMap = [],
        private bool $strict = true,
    ) {
        foreach ($classMap as $key => $value) {
            /** for a better error output if the input does not have the correct data type */
            /** @phpstan-ignore function.alreadyNarrowedType */
            if (! is_string($key) || ! is_string($value)) {
                throw DataMapperException::invalidArgument('The class map must contain only strings', [
                    'source' => (string) $key,
                    'target' => (string) $value,
                ]);
            }

            if (! interface_exists($key) && ! class_exists($key)) {
                throw DataMapperException::invalidArgument('The key class does not exist', $key);
            }

            if (! class_exists($value)) {
                throw DataMapperException::invalidArgument('The value class does not exist', $value);
            }
        }
    }

    public function getApproach(): ApproachEnum
    {
        return $this->approachEnum;
    }

    public function getAccessible(): AccessibleEnum
    {
        return $this->accessibleEnum;
    }

    /**
     * @return string[]
     */
    public function getClassMap(): array
    {
        return $this->classMap;
    }

    public function isStrict(): bool
    {
        return $this->strict;
    }

    public function mapClassName(string $objectName): string
    {
        return $this->classMap[$objectName] ?? $objectName;
    }
}
