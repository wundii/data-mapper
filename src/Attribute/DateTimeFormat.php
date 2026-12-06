<?php

declare(strict_types=1);

namespace Wundii\DataMapper\Attribute;

use Attribute;
use Override;
use Wundii\DataMapper\Converter\DateTimeFormatConverter;
use Wundii\DataMapper\Interface\ConverterAttributeInterface;

#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_METHOD | Attribute::TARGET_PARAMETER)]
final readonly class DateTimeFormat implements ConverterAttributeInterface
{
    public function __construct(
        private string $format,
        private ?string $timezone = null,
    ) {
    }

    public function getFormat(): string
    {
        return $this->format;
    }

    public function getTimezone(): ?string
    {
        return $this->timezone;
    }

    #[Override]
    public function getConverter(): string
    {
        return DateTimeFormatConverter::class;
    }
}
