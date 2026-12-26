<?php

namespace App\Tests\Entity;

use App\Entity\Notification;
use App\Entity\Reservations;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Symfony\Component\Validator\Violation\ConstraintViolationBuilderInterface;

final class ReservationsEntityTest extends TestCase
{
    public function testSameDayReservationAddsMinimumDurationViolation(): void
    {
        $sameDay = new \DateTimeImmutable('2026-12-20');
        $reservation = (new Reservations())
            ->setDateDebut($sameDay)
            ->setDateFin($sameDay);
        $builder = $this->createMock(ConstraintViolationBuilderInterface::class);
        $builder->expects(self::once())->method('atPath')->with('date_fin')->willReturnSelf();
        $builder->expects(self::once())->method('addViolation');
        $context = $this->createMock(ExecutionContextInterface::class);
        $context->expects(self::once())
            ->method('buildViolation')
            ->with('La réservation doit durer au moins un jour.')
            ->willReturn($builder);

        $reservation->validateDates($context);
    }

    public function testNotificationAssociationMaintainsBothSides(): void
    {
        $reservation = new Reservations();
        $notification = new Notification();

        $reservation->addNotification($notification);
        self::assertTrue($reservation->getNotifications()->contains($notification));
        self::assertSame($reservation, $notification->getReservation());

        $reservation->removeNotification($notification);
        self::assertFalse($reservation->getNotifications()->contains($notification));
        self::assertNull($notification->getReservation());
    }
}
