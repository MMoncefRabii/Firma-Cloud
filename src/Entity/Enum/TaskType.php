<?php
namespace App\Entity\Enum;

enum TaskType:int 
{
    case AGRI        = 0;
    case MEDICAL     = 1;
    case MAINTENANCE = 2;

    public static function fromInt(int $value): self 
    {
        return match($value) 
        {
            0 => self::AGRI,
            1 => self::MEDICAL,
            2 => self::MAINTENANCE,
            default => throw new \InvalidArgumentException('Invalid priority value'),
        };
    }
}