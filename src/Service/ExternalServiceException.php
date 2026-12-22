<?php

namespace App\Service;

use RuntimeException;

final class ExternalServiceException extends RuntimeException
{
    public static function unavailable(string $service): self
    {
        return new self(sprintf('%s is temporarily unavailable.', $service));
    }
}
