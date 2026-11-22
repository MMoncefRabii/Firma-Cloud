<?php
namespace App\Entity\Enum;

enum State:int 
{
    case PENDING  = 0;
    case PROGRESS = 1;
    case COMPLETE = 2;

    public static function fromInt(int $value): self 
    {
        return match($value) 
        {
            0 => self::PENDING,
            1 => self::PROGRESS,
            2 => self::COMPLETE,
            default => throw new \InvalidArgumentException('Invalid priority value'),
        };
    }
}