<?php

declare(strict_types=1);

namespace Unit\Resolver;

use MockClasses\Order\Status;
use MockClasses\TestIntEnum;
use PHPUnit\Framework\TestCase;
use Wundii\DataMapper\Exception\DataMapperException;
use Wundii\DataMapper\Resolver\EnumResolver;

class EnumResolverTest extends TestCase
{
    public function testCaseOfTheTargetEnumIsKept(): void
    {
        $this->assertSame(Status::CLOSED, (new EnumResolver())->resolve(Status::class, Status::CLOSED));
    }

    public function testCaseOfAnotherEnumIsRejected(): void
    {
        $this->expectException(DataMapperException::class);
        $this->expectExceptionMessage('for the enum ' . Status::class);

        (new EnumResolver())->resolve(Status::class, TestIntEnum::cases()[0]);
    }
}
