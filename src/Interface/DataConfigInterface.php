<?php

declare(strict_types=1);

namespace Wundii\DataMapper\Interface;

use Wundii\DataMapper\Enum\AccessibleEnum;
use Wundii\DataMapper\Enum\ApproachEnum;

interface DataConfigInterface
{
    public function getApproach(): ApproachEnum;

    public function getAccessible(): AccessibleEnum;

    /**
     * @return string[]
     */
    public function getClassMap(): array;

    /**
     * true: values which cannot be converted into the target type without loss throw an exception
     * false: values are converted as far as possible, e.g. the string 'abc' into the integer 0
     */
    public function isStrict(): bool;

    public function mapClassName(string $objectName): string;
}
