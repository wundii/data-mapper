<?php

declare(strict_types=1);

namespace Wundii\DataMapper\SourceData;

use ReflectionException;
use Wundii\DataMapper\Dto\ReflectionObjectDto;
use Wundii\DataMapper\Dto\Type\MixedDto;
use Wundii\DataMapper\Enum\DataTypeEnum;
use Wundii\DataMapper\Exception\DataMapperException;
use Wundii\DataMapper\Factory\ValueDtoFactory;
use Wundii\DataMapper\Interface\ConverterAttributeInterface;
use Wundii\DataMapper\Interface\DataConfigInterface;
use Wundii\DataMapper\Interface\ElementDtoInterface;
use Wundii\DataMapper\Interface\SourceDataInterface;
use Wundii\DataMapper\Parser\ReflectionClassParser;
use Wundii\DataMapper\Resolver\ConverterResolver;
use Wundii\DataMapper\Resolver\UnionTypeResolver;

/**
 * @template T of object
 * @implements SourceDataInterface<T>
 */
abstract class AbstractSourceData implements SourceDataInterface
{
    /**
     * @var ReflectionObjectDto[]
     */
    protected static array $objectPropertyDtos = [];

    protected ValueDtoFactory $valueDtoFactory;

    protected UnionTypeResolver $unionTypeResolver;

    protected ConverterResolver $converterResolver;

    /**
     * @param string|array<int|string, mixed>|object $source
     * @param class-string<T>|T $objectOrClass
     * @param string[] $rootElementTree
     */
    public function __construct(
        protected DataConfigInterface $dataConfig,
        protected string|array|object $source,
        protected string|object $objectOrClass,
        protected array $rootElementTree = [],
        protected bool $forceInstance = false,
    ) {
        $this->valueDtoFactory = new ValueDtoFactory($dataConfig->isStrict());
        $this->unionTypeResolver = new UnionTypeResolver();
        $this->converterResolver = new ConverterResolver();
    }

    /**
     * @return class-string<T>
     */
    protected function className(): string
    {
        return is_object($this->objectOrClass) ? $this->objectOrClass::class : $this->objectOrClass;
    }

    public static function clearCache(): void
    {
        self::$objectPropertyDtos = [];
    }

    /**
     * @param class-string<T>|T $objectOrClass
     * @throws DataMapperException|ReflectionException
     */
    public function resolveObjectDto(object|string $objectOrClass): ReflectionObjectDto
    {
        if (is_string($objectOrClass) && array_key_exists($objectOrClass, self::$objectPropertyDtos)) {
            return self::$objectPropertyDtos[$objectOrClass];
        }

        $reflectionObjectDto = (new ReflectionClassParser())->parse($objectOrClass);

        if (is_object($objectOrClass)) {
            return $reflectionObjectDto;
        }

        self::$objectPropertyDtos[$objectOrClass] = $reflectionObjectDto;

        return $reflectionObjectDto;
    }

    /**
     * @return array{0: DataTypeEnum, 1: ?string}
     * @throws DataMapperException
     */
    protected function resolveUnionType(
        ElementDtoInterface $elementDto,
        mixed $value,
        bool $isStructure,
        int|string $pathElement,
    ): array {
        try {
            return $this->unionTypeResolver->resolve($elementDto, $value, $isStructure);
        } catch (DataMapperException $dataMapperException) {
            throw $dataMapperException->prependPath($pathElement);
        }
    }

    /**
     * @throws DataMapperException
     */
    protected function convertValue(
        DataConfigInterface $dataConfig,
        ElementDtoInterface $elementDto,
        ConverterAttributeInterface $converterAttribute,
        mixed $value,
        int|string $pathElement,
    ): MixedDto {
        try {
            return new MixedDto(
                $this->converterResolver->convert($dataConfig, $elementDto, $converterAttribute, $value),
                $elementDto->getName(),
            );
        } catch (DataMapperException $dataMapperException) {
            throw $dataMapperException->prependPath($pathElement);
        }
    }
}
