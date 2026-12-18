<?php

namespace App\Tests\Entity;

use App\Entity\ReservationStatus;
use App\Entity\Reservations;
use PHPUnit\Framework\TestCase;

final class ReservationsLifecycleTest extends TestCase
{
    public function testLifecycleFieldsAreInitializedAndTyped(): void
    {
        $reservation = new Reservations();

        self::assertInstanceOf(\DateTimeImmutable::class, $reservation->getCreatedAt());
        self::assertSame(ReservationStatus::PENDING, $reservation->getStatus());
        self::assertNull($reservation->getConfirmedAt());
        self::assertNull($reservation->getCancelledAt());
    }

    public function testConfirmationAndCancellationTimestampsCanBeRecorded(): void
    {
        $reservation = new Reservations();
        $confirmedAt = new \DateTimeImmutable('2026-12-17 10:00:00');
        $cancelledAt = new \DateTimeImmutable('2026-12-17 11:00:00');

        $reservation->setStatus(ReservationStatus::CONFIRMED)
            ->setConfirmedAt($confirmedAt);
        self::assertSame(ReservationStatus::CONFIRMED, $reservation->getStatus());
        self::assertSame($confirmedAt, $reservation->getConfirmedAt());

        $reservation->setStatus(ReservationStatus::CANCELLED)
            ->setCancelledAt($cancelledAt);
        self::assertSame(ReservationStatus::CANCELLED, $reservation->getStatus());
        self::assertSame($cancelledAt, $reservation->getCancelledAt());
    }
}
