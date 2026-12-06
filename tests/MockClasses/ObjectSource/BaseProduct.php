<?php

declare(strict_types=1);

namespace MockClasses\ObjectSource;

class BaseProduct
{
    public string $sku = 'A-1';

    private string $internalNote = 'do not export';

}
