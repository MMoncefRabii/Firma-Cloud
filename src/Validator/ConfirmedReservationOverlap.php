<?php

namespace App\Validator;

use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_CLASS)]
final class ConfirmedReservationOverlap extends Constraint
{
    public string $message = 'Une réservation confirmée existe déjà pour cet équipement à ces dates.';

    public function getTargets(): string
    {
        return self::CLASS_CONSTRAINT;
    }
}
