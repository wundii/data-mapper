<?php

declare(strict_types=1);

namespace Integration;

use MockClasses\ObjectSource\Address;
use MockClasses\ObjectSource\AddressExport;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Wundii\DataMapper\DataConfig;
use Wundii\DataMapper\DataMapper;
use Wundii\DataMapper\Enum\ApproachEnum;
use Wundii\DataMapper\Parser\AbstractReflectionParser;
use Wundii\DataMapper\Parser\ReflectionUseParser;
use Wundii\DataMapper\SourceData\AbstractSourceData;

class CacheTest extends TestCase
{
    private const CACHES = [
        [AbstractReflectionParser::class, 'reflectionClassCache'],
        [AbstractReflectionParser::class, 'reflectionClassPropertiesCache'],
        [AbstractReflectionParser::class, 'reflectionClassElementCache'],
        [AbstractReflectionParser::class, 'reflectionObjectDtoCache'],
        [ReflectionUseParser::class, 'useStatementsCache'],
        [AbstractSourceData::class, 'objectPropertyDtos'],
    ];

    /**
     * @return array<string, int>
     */
    private function cacheSizes(): array
    {
        $sizes = [];
        foreach (self::CACHES as [$class, $property]) {
            $value = (new ReflectionProperty($class, $property))->getValue();
            $sizes[$property] = is_countable($value) ? count($value) : 0;
        }

        return $sizes;
    }

    public function testClearCachesReleasesTheMetadataOfAllMappedClasses(): void
    {
        $dataMapper = new DataMapper(new DataConfig(ApproachEnum::PROPERTY));
        $dataMapper->object(new Address('Köln', '50667'), AddressExport::class);

        $this->assertGreaterThan(0, array_sum($this->cacheSizes()));

        DataMapper::clearCaches();

        $this->assertSame(0, array_sum($this->cacheSizes()), json_encode($this->cacheSizes(), JSON_THROW_ON_ERROR));
    }

    public function testMappingWorksAfterTheCachesWereCleared(): void
    {
        $dataMapper = new DataMapper(new DataConfig(ApproachEnum::PROPERTY));
        $address = new Address('Köln', '50667');

        $before = $dataMapper->object($address, AddressExport::class);
        DataMapper::clearCaches();
        $after = $dataMapper->object($address, AddressExport::class);

        $this->assertEquals($before, $after);
    }
}
