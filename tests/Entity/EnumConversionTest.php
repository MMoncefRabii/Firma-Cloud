<?php

namespace App\Tests\Entity;

use App\Entity\Enum\Priority;
use App\Entity\Enum\State;
use PHPUnit\Framework\TestCase;

final class EnumConversionTest extends TestCase
{
    public function testStateFromIntMapsSupportedValues(): void
    {
        self::assertSame(State::PENDING, State::fromInt(0));
        self::assertSame(State::PROGRESS, State::fromInt(1));
        self::assertSame(State::COMPLETE, State::fromInt(2));
    }

    public function testPriorityFromIntMapsSupportedValues(): void
    {
        self::assertSame(Priority::LOW, Priority::fromInt(0));
        self::assertSame(Priority::MID, Priority::fromInt(1));
        self::assertSame(Priority::HIGH, Priority::fromInt(2));
    }

    public function testInvalidStateValueIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        State::fromInt(99);
    }

    public function testInvalidPriorityValueIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Priority::fromInt(99);
    }
}
