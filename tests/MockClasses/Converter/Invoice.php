<?php

declare(strict_types=1);

namespace MockClasses\Converter;

use DateTime;
use DateTimeImmutable;
use DateTimeInterface;
use Wundii\DataMapper\Attribute\Converter;
use Wundii\DataMapper\Attribute\DateTimeFormat;

final class Invoice
{
    #[DateTimeFormat('d.m.Y')]
    public ?DateTimeImmutable $date = null;

    #[DateTimeFormat('d.m.Y H:i', 'Europe/Berlin')]
    public ?DateTime $paidAt = null;

    #[DateTimeFormat('Y-m-d')]
    public ?DateTimeInterface $dueDate = null;

    #[Converter(CentConverter::class)]
    public int $cents = 0;

    /**
     * @var string[]
     */
    #[Separated(';')]
    public array $tags = [];

    #[Converter(PositionConverter::class)]
    public string $position = '';

    private ?DateTimeImmutable $shippedAt = null;

    public function __construct(
        #[DateTimeFormat('d.m.Y')]
        public ?DateTimeImmutable $createdAt = null,
    ) {
    }

    #[DateTimeFormat('d.m.Y')]
    public function setShippedAt(?DateTimeImmutable $shippedAt): void
    {
        $this->shippedAt = $shippedAt;
    }

    public function getShippedAt(): ?DateTimeImmutable
    {
        return $this->shippedAt;
    }
}
