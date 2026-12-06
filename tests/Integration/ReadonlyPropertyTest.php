<?php

declare(strict_types=1);

namespace Integration;

use MockClasses\ReadonlyClass;
use MockClasses\ReadonlyProperties;
use PHPUnit\Framework\TestCase;
use Wundii\DataMapper\DataConfig;
use Wundii\DataMapper\DataMapper;
use Wundii\DataMapper\Enum\ApproachEnum;

class ReadonlyPropertyTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private function source(): array
    {
        return [
            'id' => 5,
            'name' => 'Nostromo',
            'sub' => [
                'value' => 'Weyland-Yutani',
            ],
        ];
    }

    public function testPropertyApproachInitializesReadonlyProperties(): void
    {
        $dataMapper = new DataMapper(new DataConfig(ApproachEnum::PROPERTY));

        $return = $dataMapper->array($this->source(), ReadonlyProperties::class);

        $this->assertSame(5, $return->id);
        $this->assertSame('Nostromo', $return->name);
        $this->assertInstanceOf(ReadonlyClass::class, $return->sub);
        $this->assertSame('Weyland-Yutani', $return->sub->value);
    }
}
