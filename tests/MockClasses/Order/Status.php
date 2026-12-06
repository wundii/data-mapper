<?php

declare(strict_types=1);

namespace MockClasses\Order;

enum Status: string
{
    case OPEN = 'open';
    case CLOSED = 'closed';
}
