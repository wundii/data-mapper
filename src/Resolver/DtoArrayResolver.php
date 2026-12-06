<?php

declare(strict_types=1);

namespace Wundii\DataMapper\Resolver;

use ReflectionException;
use Wundii\DataMapper\Exception\DataMapperException;
use Wundii\DataMapper\Interface\ArrayDtoInterface;
use Wundii\DataMapper\Interface\DataConfigInterface;
use Wundii\DataMapper\Interface\ObjectDtoInterface;
use Wundii\DataMapper\Interface\TypeDtoInterface;
use Wundii\DataMapper\Interface\ValueDtoInterface;

final readonly class DtoArrayResolver
{
    public function __construct(
        private DtoObjectResolver $dtoObjectResolver = new DtoObjectResolver(),
    ) {
    }

    /**
     * @throws DataMapperException|ReflectionException
     */
    public function matchValue(
        DataConfigInterface $dataConfig,
        TypeDtoInterface $typeDto,
    ): mixed {
        return match (true) {
            $typeDto instanceof ArrayDtoInterface => $this->resolve($dataConfig, $typeDto),
            $typeDto instanceof ObjectDtoInterface => $this->dtoObjectResolver->resolve($dataConfig, $typeDto),
            $typeDto instanceof ValueDtoInterface => $typeDto->getValue(),
            default => throw DataMapperException::error('TypeDtoInterface not implemented: ' . $typeDto::class),
        };
    }

    /**
     * @return mixed[]
     * @throws DataMapperException|ReflectionException
     */
    public function resolve(
        DataConfigInterface $dataConfig,
        ArrayDtoInterface $arrayDto
    ): array {
        $return = [];

        foreach ($arrayDto->getValue() as $key => $typeDto) {
            try {
                $data = $this->matchValue($dataConfig, $typeDto);
            } catch (DataMapperException $dataMapperException) {
                throw $dataMapperException->prependPath($key);
            }

            if ($typeDto instanceof ObjectDtoInterface && $data === null) {
                continue;
            }

            $return[$key] = $data;
        }

        return $return;
    }
}
