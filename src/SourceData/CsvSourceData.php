<?php

declare(strict_types=1);

namespace Wundii\DataMapper\SourceData;

use Override;
use ReflectionException;
use Wundii\DataMapper\Dto\CsvDto;
use Wundii\DataMapper\Enum\SourceTypeEnum;
use Wundii\DataMapper\Exception\DataMapperException;

/**
 * @template T of object
 * @extends AbstractSourceData<T>
 */
final class CsvSourceData extends AbstractSourceData
{
    public const SOURCE_TYPE = SourceTypeEnum::CSV;

    public function isFile(string $filename): bool
    {
        $filename = substr($filename, 0, 500);
        $filename = preg_replace('/\r\n|\r|\n/', '', $filename);

        return is_file((string) $filename);
    }

    /**
     * @return T
     * @throws DataMapperException
     */
    #[Override]
    public function resolve(): object
    {
        throw DataMapperException::error(sprintf('The %s source can only be mapped as a list, use DataMapper::list()', self::SOURCE_TYPE->value));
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
        $isContent = false;

        if (! $this->source instanceof CsvDto) {
            throw DataMapperException::error(sprintf('The %s source is not from type CsvDto', $sourceTypeEnum->value));
        }

        if ($this->source->getHeaderLine() >= $this->source->getFirstLine()) {
            throw DataMapperException::error(
                sprintf(
                    'The header line (%d) must be before the first data line (%d) in %s source.',
                    $this->source->getHeaderLine(),
                    $this->source->getFirstLine(),
                    $sourceTypeEnum->value
                )
            );
        }

        $source = $this->source->getSource();
        if (! $this->isFile($source)) {
            $isContent = true;
            $tempPath = tempnam(sys_get_temp_dir(), 'CSV_');

            if ($tempPath === false || file_put_contents($tempPath, $source) === false) {
                throw DataMapperException::error(sprintf('The file "%s" could not be written', $source));
            }

            $source = $tempPath;
        }

        try {
            if (! file_exists($source)) {
                throw DataMapperException::error(sprintf('The file "%s" could not be read', $source));
            }

            $csvArray = $this->readRows($this->source, $source);
        } finally {
            if ($isContent) {
                unlink($source);
            }
        }

        return new ArraySourceData(
            $this->dataConfig,
            $csvArray,
            $this->objectOrClass,
            $this->rootElementTree,
            $this->forceInstance,
        );
    }

    /**
     * @return array<int, array<string, string|null>>
     * @throws DataMapperException
     */
    private function readRows(CsvDto $csvDto, string $path): array
    {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw DataMapperException::error(sprintf('The file "%s" could not be read', $path));
        }

        $header = [];
        $rows = [];

        try {
            for ($line = 0; ($row = fgetcsv($handle, null, $csvDto->getSeparator(), $csvDto->getEnclosure(), $csvDto->getEscape())) !== false; ++$line) {
                if ($line === $csvDto->getHeaderLine()) {
                    $header = array_map(strval(...), $row);
                    continue;
                }

                if ($line < $csvDto->getFirstLine() || count($row) !== count($header)) {
                    continue;
                }

                /** an empty line at the end of the file is not a row */
                if ($row === [null] && feof($handle)) {
                    continue;
                }

                $rows[] = array_combine($header, $row);
            }
        } finally {
            fclose($handle);
        }

        return $rows;
    }
}
