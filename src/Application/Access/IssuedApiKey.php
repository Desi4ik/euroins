<?php

declare(strict_types=1);

namespace App\Application\Access;

final readonly class IssuedApiKey
{
    public function __construct(
        public string $id,
        public string $plainKey,
        public string $prefix,
        public ?\DateTimeImmutable $expiresAt,
    ) {
    }
}
