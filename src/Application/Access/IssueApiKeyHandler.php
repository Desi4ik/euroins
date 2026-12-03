<?php

declare(strict_types=1);

namespace App\Application\Access;

use App\Domain\Access\ApiKeyStore;
use App\Domain\Access\NewApiKey;
use App\Domain\Exception\InvalidInput;
use Psr\Clock\ClockInterface;
use Symfony\Component\Uid\Uuid;

final readonly class IssueApiKeyHandler
{
    public function __construct(
        private ApiKeyStore $keys,
        private ClockInterface $clock,
    ) {
    }

    public function handle(string $name, ?int $ttlDays): IssuedApiKey
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 120) {
            throw InvalidInput::because('invalid_api_key', 'Имя ключа должно быть от 1 до 120 символов.');
        }

        if ($ttlDays !== null && ($ttlDays < 1 || $ttlDays > 3650)) {
            throw InvalidInput::because('invalid_api_key', 'Срок жизни ключа должен быть от 1 до 3650 дней.');
        }

        $now = $this->clock->now();
        $secret = 'ei_'.rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $expiresAt = $ttlDays === null ? null : $now->modify(sprintf('+%d days', $ttlDays));
        $id = Uuid::v7()->toRfc4122();

        $this->keys->save(new NewApiKey(
            $id,
            hash('sha256', $secret),
            substr($secret, 0, 11),
            $name,
            $now,
            $expiresAt,
        ));

        return new IssuedApiKey($id, $secret, substr($secret, 0, 11), $expiresAt);
    }
}
