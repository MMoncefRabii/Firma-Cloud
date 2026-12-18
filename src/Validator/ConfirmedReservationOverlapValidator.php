<?php

namespace App\Validator;

use App\Entity\ReservationStatus;
use App\Entity\Reservations;
use App\Repository\ReservationsRepository;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

final class ConfirmedReservationOverlapValidator extends ConstraintValidator
{
    public function __construct(private readonly ReservationsRepository $reservationsRepository)
    {
    }

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof ConfirmedReservationOverlap) {
            throw new UnexpectedTypeException($constraint, ConfirmedReservationOverlap::class);
        }

        if (!$value instanceof Reservations
            || $value->getStatus() !== ReservationStatus::CONFIRMED
            || !$value->getEquipement()
            || !$value->getDateDebut()
            || !$value->getDateFin()
        ) {
            return;
        }

        if ($this->reservationsRepository->findConfirmedOverlaps($value) !== []) {
            $this->context->buildViolation($constraint->message)
                ->atPath('date_debut')
                ->addViolation();
        }
    }
}
