<?php

declare(strict_types=1);

namespace Wundii\DataMapper\Interface;

interface ConverterAttributeInterface
{
    /**
     * @return class-string<ConverterInterface>
     */
    public function getConverter(): string;
}
