<?php

declare(strict_types=1);

namespace Wundii\DataMapper\Converter;

use DateTime;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Override;
use Wundii\DataMapper\Attribute\DateTimeFormat;
use Wundii\DataMapper\Exception\DataMapperException;
use Wundii\DataMapper\Interface\ConverterAttributeInterface;
use Wundii\DataMapper\Interface\ConverterInterface;

final class DateTimeFormatConverter implements ConverterInterface
{
    /**
     * @throws DataMapperException
     */
    #[Override]
    public function convert(mixed $value, ConverterAttributeInterface $converterAttribute, ?string $targetType): DateTimeInterface
    {
        if (! $converterAttribute instanceof DateTimeFormat) {
            throw DataMapperException::error(sprintf('The %s requires the attribute %s', self::class, DateTimeFormat::class));
        }

        if (! is_string($value) && ! is_int($value)) {
            throw DataMapperException::error(sprintf('Expected a string for the date format %s, got %s', $converterAttribute->getFormat(), get_debug_type($value)));
        }

        $class = match (true) {
            $targetType === null, $targetType === DateTimeInterface::class => DateTimeImmutable::class,
            is_a($targetType, DateTimeImmutable::class, true), is_a($targetType, DateTime::class, true) => $targetType,
            default => throw DataMapperException::error(sprintf('The target type %s is not a DateTime or DateTimeImmutable', $targetType)),
        };

        /** without the reset all fields which are not part of the format would be filled with the current time */
        $format = $converterAttribute->getFormat();
        if (! str_contains($format, '!') && ! str_contains($format, '|')) {
            $format = '!' . $format;
        }

        $timezone = $converterAttribute->getTimezone() === null
            ? null
            : new DateTimeZone($converterAttribute->getTimezone());

        $dateTime = $class::createFromFormat($format, (string) $value, $timezone);

        /** e.g. 31.02.2026 is parsed as 03.03.2026 with a warning */
        $errors = $class::getLastErrors();
        if ($dateTime === false || ($errors !== false && $errors['warning_count'] > 0)) {
            throw DataMapperException::error(sprintf('Invalid date %s for the format %s', var_export($value, true), $converterAttribute->getFormat()));
        }

        return $dateTime;
    }
}
