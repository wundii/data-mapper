<?php

declare(strict_types=1);

namespace Wundii\DataMapper\SourceData;

use Override;
use ReflectionException;
use SplFileObject;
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

            $csv = new SplFileObject($source);
            $csv->setFlags(SplFileObject::READ_CSV);
            $csv->setCsvControl(
                $this->source->getSeparator(),
                $this->source->getEnclosure(),
                $this->source->getEscape(),
            );

            $csv->rewind();
            $csv->seek($this->source->getHeaderLine());

            /** @var string[] $header */
            $header = (array) $csv->current();
            $headerCnt = count($header);
            $csvArray = [];

            for ($csv->seek($this->source->getFirstLine()); ! $csv->eof(); $csv->next()) {
                $row = (array) $csv->current();

                if (count($row) !== $headerCnt) {
                    continue;
                }

                /**
                 * Skip empty rows at the end of the file.
                 */
                /** @phpstan-ignore-next-line bug, Left side of && is always false. ->oef() can be false or true*/
                if ($csv->eof() && $row === [null]) {
                    continue;
                }

                $csvArray[] = array_combine($header, $row);

            }
        } finally {
            if ($isContent) {
                unset($csv);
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
}
