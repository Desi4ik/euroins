<?php

declare(strict_types=1);

namespace App\Domain\Access;

final readonly class NewApiKey
{
    public function __construct(
        public string $id,
        public string $keyHash,
        public string $keyPrefix,
        public string $name,
        public \DateTimeImmutable $createdAt,
        public ?\DateTimeImmutable $expiresAt,
    ) {
    }
}
