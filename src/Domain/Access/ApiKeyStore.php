<?php

declare(strict_types=1);

namespace App\Domain\Access;

interface ApiKeyStore
{
    public function save(NewApiKey $key): void;

    public function findValid(string $plainKey, \DateTimeImmutable $now): ?ApiCredential;

    public function revoke(string $id, \DateTimeImmutable $now): void;
}
