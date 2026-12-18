<?php

namespace App\Tests\Entity;

use App\Entity\Equipements;
use App\Entity\ReservationStatus;
use App\Entity\Reservations;
use PHPUnit\Framework\TestCase;

final class EquipementsAvailabilityTest extends TestCase
{
    public function testEquipmentIsAvailableWhenThereIsNoConfirmedReservationForToday(): void
    {
        $equipement = new Equipements();

        $reservation = $this->reservationForDates('yesterday', 'tomorrow', ReservationStatus::PENDING);
        $equipement->addReservation($reservation);

        self::assertTrue($equipement->isAvailable());
    }

    public function testEquipmentIsUnavailableDuringAConfirmedReservation(): void
    {
        $equipement = new Equipements();
        $reservation = $this->reservationForDates('yesterday', 'tomorrow', ReservationStatus::CONFIRMED);
        $equipement->addReservation($reservation);

        self::assertFalse($equipement->isAvailable());

        $reservation->setStatus(ReservationStatus::CANCELLED);
        self::assertTrue($equipement->isAvailable());
    }

    public function testReservationsOutsideTodayDoNotMakeEquipmentUnavailable(): void
    {
        $equipement = new Equipements();
        $equipement->addReservation(
            $this->reservationForDates('-2 days', 'today', ReservationStatus::CONFIRMED)
        );
        $equipement->addReservation(
            $this->reservationForDates('tomorrow', '+2 days', ReservationStatus::CONFIRMED)
        );

        self::assertTrue($equipement->isAvailable());
    }

    private function reservationForDates(
        string $start,
        string $end,
        ReservationStatus $status
    ): Reservations {
        return (new Reservations())
            ->setDateDebut(new \DateTimeImmutable($start))
            ->setDateFin(new \DateTimeImmutable($end))
            ->setStatus($status);
    }
}
