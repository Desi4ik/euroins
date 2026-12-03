<?php

declare(strict_types=1);

namespace App\Application\Access;

use App\Domain\Access\ApiKeyStore;
use Psr\Clock\ClockInterface;

final readonly class RevokeApiKeyHandler
{
    public function __construct(
        private ApiKeyStore $keys,
        private ClockInterface $clock,
    ) {
    }

    public function handle(string $id): void
    {
        $this->keys->revoke($id, $this->clock->now());
    }
}
