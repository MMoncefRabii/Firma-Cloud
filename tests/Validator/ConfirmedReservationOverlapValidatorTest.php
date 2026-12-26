<?php

namespace App\Tests\Validator;

use App\Entity\Equipements;
use App\Entity\ReservationStatus;
use App\Entity\Reservations;
use App\Repository\ReservationsRepository;
use App\Validator\ConfirmedReservationOverlap;
use App\Validator\ConfirmedReservationOverlapValidator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Component\Validator\Violation\ConstraintViolationBuilderInterface;

final class ConfirmedReservationOverlapValidatorTest extends TestCase
{
    public function testConfirmedOverlapAddsViolationAtStartDate(): void
    {
        $reservation = $this->validConfirmedReservation();
        $repository = $this->createMock(ReservationsRepository::class);
        $repository->expects(self::once())
            ->method('findConfirmedOverlaps')
            ->with($reservation)
            ->willReturn([new Reservations()]);
        $builder = $this->createMock(ConstraintViolationBuilderInterface::class);
        $builder->expects(self::once())->method('atPath')->with('date_debut')->willReturnSelf();
        $builder->expects(self::once())->method('addViolation');
        $context = $this->createMock(ExecutionContextInterface::class);
        $context->expects(self::once())
            ->method('buildViolation')
            ->with('Une réservation confirmée existe déjà pour cet équipement à ces dates.')
            ->willReturn($builder);
        $validator = new ConfirmedReservationOverlapValidator($repository);
        $validator->initialize($context);

        $validator->validate($reservation, new ConfirmedReservationOverlap());
    }

    public function testNonConfirmedReservationDoesNotQueryForOverlaps(): void
    {
        $reservation = $this->validConfirmedReservation()->setStatus(ReservationStatus::PENDING);
        $repository = $this->createMock(ReservationsRepository::class);
        $repository->expects(self::never())->method('findConfirmedOverlaps');
        $context = $this->createMock(ExecutionContextInterface::class);
        $context->expects(self::never())->method('buildViolation');
        $validator = new ConfirmedReservationOverlapValidator($repository);
        $validator->initialize($context);

        $validator->validate($reservation, new ConfirmedReservationOverlap());
    }

    public function testUnexpectedConstraintTypeIsRejected(): void
    {
        $validator = new ConfirmedReservationOverlapValidator(
            $this->createMock(ReservationsRepository::class),
        );

        $this->expectException(UnexpectedTypeException::class);
        $validator->validate(new \stdClass(), $this->createMock(\Symfony\Component\Validator\Constraint::class));
    }

    private function validConfirmedReservation(): Reservations
    {
        return (new Reservations())
            ->setStatus(ReservationStatus::CONFIRMED)
            ->setEquipement(new Equipements())
            ->setDateDebut(new \DateTimeImmutable('2026-12-20'))
            ->setDateFin(new \DateTimeImmutable('2026-12-21'));
    }
}
