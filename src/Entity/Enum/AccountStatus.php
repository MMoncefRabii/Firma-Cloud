<?php

namespace App\Entity\Enum;

enum AccountStatus: string
{
    case ACTIVE = 'active';
    case BANNED = 'banned';
    case ARCHIVED = 'archived';
    case DELETED = 'deleted';
}
