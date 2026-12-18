<?php

namespace App\Entity;

enum ReservationStatus: string
{
    case PENDING = 'en attente';
    case CONFIRMED = 'accepté';
    case CANCELLED = 'annulé';
    case REJECTED = 'rejeté';
}
