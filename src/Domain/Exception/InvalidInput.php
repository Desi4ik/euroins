<?php

declare(strict_types=1);

namespace App\Domain\Exception;

final class InvalidInput extends DomainException
{
    public static function because(string $errorCode, string $message): self
    {
        return new self($message, $errorCode, 422);
    }
}
