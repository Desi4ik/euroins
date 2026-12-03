<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: \App\Repository\ApiKeyRepository::class)]
#[ORM\Table(name: 'api_keys')]
#[ORM\UniqueConstraint(name: 'api_keys_hash_unique', columns: ['key_hash'])]
class ApiKey
{
    #[ORM\Id]
    #[ORM\Column(type: 'guid')]
    private string $id;

    #[ORM\Column(name: 'key_hash', length: 64)]
    private string $keyHash;

    #[ORM\Column(name: 'key_prefix', length: 16)]
    private string $keyPrefix;

    #[ORM\Column(length: 120)]
    private string $name;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $expiresAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $revokedAt = null;

    public function __construct(
        string $id,
        string $keyHash,
        string $keyPrefix,
        string $name,
        \DateTimeImmutable $createdAt,
        ?\DateTimeImmutable $expiresAt,
    ) {
        $this->id = $id;
        $this->keyHash = $keyHash;
        $this->keyPrefix = $keyPrefix;
        $this->name = $name;
        $this->createdAt = $createdAt;
        $this->expiresAt = $expiresAt;
    }

    public function id(): string
    {
        return $this->id;
    }

    public function keyHash(): string
    {
        return $this->keyHash;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function expiresAt(): ?\DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function isUsableAt(\DateTimeImmutable $now): bool
    {
        if ($this->revokedAt !== null) {
            return false;
        }

        return $this->expiresAt === null || $this->expiresAt > $now;
    }

    public function revoke(\DateTimeImmutable $now): void
    {
        $this->revokedAt ??= $now;
    }
}
