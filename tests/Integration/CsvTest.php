<?php

declare(strict_types=1);

namespace Integration;

use Integration\Objects\ApproachBasic\BaseMix;
use Integration\Objects\Types\TypeString;
use PHPUnit\Framework\TestCase;
use Wundii\DataMapper\DataConfig;
use Wundii\DataMapper\DataMapper;
use Wundii\DataMapper\Enum\ApproachEnum;
use Wundii\DataMapper\Exception\DataMapperException;

class CsvTest extends TestCase
{
    public function dataMapper(ApproachEnum $approachEnum = ApproachEnum::PROPERTY): DataMapper
    {
        $dataConfig = new DataConfig($approachEnum);
        return new DataMapper($dataConfig);
    }

    public function testListOfStringsDefaultContent(): void
    {
        $csv = "string\n" .
            "Nostromo\n" .
            "Weyland-Yutani\n";

        $return = $this->dataMapper()
            ->list()
            ->csv($csv, TypeString::class);

        $expected = [
            new TypeString('Nostromo'),
            new TypeString('Weyland-Yutani'),
        ];

        $this->assertCount(2, $return);
        $this->assertEquals($expected, $return);
    }

    public function testListOfStringsDefaultFile(): void
    {
        $csv = "string\n" .
            "Nostromo\n" .
            "Weyland-Yutani\n";
        $tempPath = tempnam(sys_get_temp_dir(), 'CSV_');
        file_put_contents($tempPath, $csv);

        $return = $this->dataMapper()
            ->list()
            ->csv($tempPath, TypeString::class);

        $expected = [
            new TypeString('Nostromo'),
            new TypeString('Weyland-Yutani'),
        ];

        $this->assertFileExists($tempPath);
        $this->assertCount(2, $return);
        $this->assertEquals($expected, $return);

        unlink($tempPath);
    }

    public function testListOfStringsWithDescriptionLine(): void
    {
        $csv = "description\n" .
            "string\n" .
            "Nostromo\n" .
            "Weyland-Yutani\n";

        $return = $this->dataMapper()
            ->list()
            ->csv(
                $csv,
                TypeString::class,
                headerLine: 2,
                firstLine: 3,
            );

        $expected = [
            new TypeString('Nostromo'),
            new TypeString('Weyland-Yutani'),
        ];

        $this->assertCount(2, $return);
        $this->assertEquals($expected, $return);
    }

    public function testListOfStringsStartFromThirdLine(): void
    {
        $csv = "string\n" .
            "ignoreLine\n" .
            "Nostromo\n" .
            "Weyland-Yutani\n";

        $return = $this->dataMapper()
            ->list()
            ->csv(
                $csv,
                TypeString::class,
                firstLine: 3,
            );

        $expected = [
            new TypeString('Nostromo'),
            new TypeString('Weyland-Yutani'),
        ];

        $this->assertCount(2, $return);
        $this->assertEquals($expected, $return);
    }

    public function testListOfStringsWithDelimiter(): void
    {
        $csv = "AMOUNT,name\n" .
            "1000,Nostromo\n" .
            "1001,Weyland-Yutani\n";

        $return = $this->dataMapper(ApproachEnum::CONSTRUCTOR)->list()->csv(
            $csv,
            BaseMix::class,
        );

        $expected = [
            new BaseMix(1000, 'Nostromo'),
            new BaseMix(1001, 'Weyland-Yutani'),
        ];

        $this->assertCount(2, $return);
        $this->assertEquals($expected, $return);
    }

    public function testListOfStringsWithCustomDelimiter(): void
    {
        $csv = "AMOUNT;name\n" .
            "1000;Nostromo\n" .
            "1001;Weyland-Yutani\n";

        $return = $this->dataMapper(ApproachEnum::CONSTRUCTOR)->list()->csv(
            $csv,
            BaseMix::class,
            separator: ';',
        );

        $expected = [
            new BaseMix(1000, 'Nostromo'),
            new BaseMix(1001, 'Weyland-Yutani'),
        ];

        $this->assertCount(2, $return);
        $this->assertEquals($expected, $return);
    }

    public function testListOfStringsWithEnclosure(): void
    {
        $csv = "\"AMOUNT\",\"name\"\n" .
            "1000,\"Nostromo\"\n" .
            "1001,\"Weyland-Yutani\"\n";

        $return = $this->dataMapper(ApproachEnum::CONSTRUCTOR)->list()->csv(
            $csv,
            BaseMix::class,
        );

        $expected = [
            new BaseMix(1000, 'Nostromo'),
            new BaseMix(1001, 'Weyland-Yutani'),
        ];

        $this->assertCount(2, $return);
        $this->assertEquals($expected, $return);
    }

    public function testListOfStringsWithCustomEnclosure(): void
    {
        $csv = "'AMOUNT','name'\n" .
            "1000,'Nostromo'\n" .
            "1001,'Weyland-Yutani'\n";

        $return = $this->dataMapper(ApproachEnum::CONSTRUCTOR)->list()->csv(
            $csv,
            BaseMix::class,
            enclosure: "'",
        );

        $expected = [
            new BaseMix(1000, 'Nostromo'),
            new BaseMix(1001, 'Weyland-Yutani'),
        ];

        $this->assertCount(2, $return);
        $this->assertEquals($expected, $return);
    }

    public function testListOfStringsWithUnsortedColumns(): void
    {
        $csv = "name,AMOUNT\n" .
            "Nostromo,1000\n" .
            "Weyland-Yutani,1001\n";

        $return = $this->dataMapper(ApproachEnum::CONSTRUCTOR)->list()->csv(
            $csv,
            BaseMix::class,
        );

        $expected = [
            new BaseMix(1000, 'Nostromo'),
            new BaseMix(1001, 'Weyland-Yutani'),
        ];

        $this->assertCount(2, $return);
        $this->assertEquals($expected, $return);
    }

    public function testEmptyContentDoesNotReportWriteError(): void
    {
        $return = $this->dataMapper(ApproachEnum::CONSTRUCTOR)->list()->csv(
            '',
            BaseMix::class,
        );

        $this->assertSame([], $return);
    }

    public function testTemporaryFileIsRemovedOnFailure(): void
    {
        $before = glob(sys_get_temp_dir() . '/CSV_*') ?: [];

        try {
            $this->dataMapper(ApproachEnum::CONSTRUCTOR)->list()->csv(
                '',
                BaseMix::class,
            );
        } catch (DataMapperException) {
            // expected, the empty source cannot be mapped
        }

        $after = glob(sys_get_temp_dir() . '/CSV_*') ?: [];

        $this->assertSame($before, $after);
    }

    public function testFieldWithLineBreak(): void
    {
        $csv = "amount,name\n" .
            "1000,\"Nostromo\nUSCSS\"\n" .
            "1001,Weyland-Yutani\n";

        $return = $this->dataMapper(ApproachEnum::CONSTRUCTOR)->list()->csv($csv, BaseMix::class);

        $this->assertEquals([
            new BaseMix(1000, "Nostromo\nUSCSS"),
            new BaseMix(1001, 'Weyland-Yutani'),
        ], $return);
    }

    public function testHeaderLineIsCountedInRecordsAndNotInPhysicalLines(): void
    {
        $csv = "\"exported by\nWeyland-Yutani\"\n" .
            "amount,name\n" .
            "1000,Nostromo\n";

        $return = $this->dataMapper(ApproachEnum::CONSTRUCTOR)->list()->csv($csv, BaseMix::class, headerLine: 2, firstLine: 3);

        $this->assertEquals([new BaseMix(1000, 'Nostromo')], $return);
    }

    public function testEmptyLinesAndWindowsLineEndingsAreIgnored(): void
    {
        $csv = "amount,name\r\n" .
            "1000,Nostromo\r\n" .
            "\r\n" .
            "1001,Weyland-Yutani\r\n" .
            "\r\n";

        $return = $this->dataMapper(ApproachEnum::CONSTRUCTOR)->list()->csv($csv, BaseMix::class);

        $this->assertEquals([
            new BaseMix(1000, 'Nostromo'),
            new BaseMix(1001, 'Weyland-Yutani'),
        ], $return);
    }

    public function testLastRowWithoutLineBreak(): void
    {
        $return = $this->dataMapper(ApproachEnum::CONSTRUCTOR)->list()->csv("amount,name\n1000,Nostromo", BaseMix::class);

        $this->assertEquals([new BaseMix(1000, 'Nostromo')], $return);
    }
}
