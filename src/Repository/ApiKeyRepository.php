<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Access\ApiCredential;
use App\Domain\Access\ApiKeyStore;
use App\Domain\Access\NewApiKey;
use App\Domain\Exception\ApiKeyNotFound;
use App\Entity\ApiKey;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Uuid;

/**
 * Секрет — 256 бит случайности. SHA-256 здесь ключ поиска по уникальному
 * индексу, а не хеш пароля. Отдельный кэш поиска не нужен: индекс дешевле
 * второго источника правды и не задерживает отзыв ключа.
 *
 * @extends ServiceEntityRepository<ApiKey>
 */
final class ApiKeyRepository extends ServiceEntityRepository implements ApiKeyStore
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ApiKey::class);
    }

    public function save(NewApiKey $key): void
    {
        $this->getEntityManager()->persist(new ApiKey(
            $key->id,
            $key->keyHash,
            $key->keyPrefix,
            $key->name,
            $key->createdAt,
            $key->expiresAt,
        ));
        $this->getEntityManager()->flush();
    }

    public function findValid(string $plainKey, \DateTimeImmutable $now): ?ApiCredential
    {
        $key = $this->findOneBy(['keyHash' => hash('sha256', $plainKey)]);
        if (!$key instanceof ApiKey || !$key->isUsableAt($now)) {
            return null;
        }

        return new ApiCredential($key->id(), $key->name());
    }

    public function revoke(string $id, \DateTimeImmutable $now): void
    {
        if (!Uuid::isValid($id)) {
            throw new ApiKeyNotFound();
        }

        $key = $this->find($id);
        if (!$key instanceof ApiKey) {
            throw new ApiKeyNotFound();
        }

        $key->revoke($now);
        $this->getEntityManager()->flush();
    }
}
