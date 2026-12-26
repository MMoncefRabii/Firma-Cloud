<?php

namespace App\Tests\Entity;

use App\Entity\Equipements;
use App\Entity\ReservationStatus;
use App\Entity\Reservations;
use PHPUnit\Framework\TestCase;

final class EquipementsEntityTest extends TestCase
{
    public function testConfirmedReservationForTodayMakesEquipmentUnavailable(): void
    {
        $today = new \DateTimeImmutable('today');
        $reservation = (new Reservations())
            ->setDateDebut($today)
            ->setDateFin($today->modify('+1 day'))
            ->setStatus(ReservationStatus::CONFIRMED);
        $equipment = (new Equipements())->addReservation($reservation);

        self::assertFalse($equipment->isAvailable());
    }

    public function testPendingReservationDoesNotBlockEquipmentAvailability(): void
    {
        $today = new \DateTimeImmutable('today');
        $reservation = (new Reservations())
            ->setDateDebut($today)
            ->setDateFin($today->modify('+1 day'))
            ->setStatus(ReservationStatus::PENDING);
        $equipment = (new Equipements())->addReservation($reservation);

        self::assertTrue($equipment->isAvailable());
    }

    public function testRemovingReservationClearsItsEquipmentReference(): void
    {
        $equipment = new Equipements();
        $reservation = new Reservations();
        $equipment->addReservation($reservation);

        $equipment->removeReservation($reservation);

        self::assertFalse($equipment->getReservations()->contains($reservation));
        self::assertNull($reservation->getEquipement());
    }
}
