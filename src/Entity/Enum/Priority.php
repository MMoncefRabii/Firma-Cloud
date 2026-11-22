<?php
namespace App\Entity\Enum;

enum Priority:int 
{
    case LOW  = 0;
    case MID  = 1;
    case HIGH = 2;

    public static function fromInt(int $value): self 
    {
        return match($value) 
        {
            0 => self::LOW,
            1 => self::MID,
            2 => self::HIGH,
            default => throw new \InvalidArgumentException('Invalid priority value'),
        };
    }
}