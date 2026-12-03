<?php

declare(strict_types=1);

namespace App\Domain\Exception;

final class ApiKeyNotFound extends DomainException
{
    public function __construct()
    {
        parent::__construct('Ключ доступа не найден.', 'api_key_not_found', 404);
    }
}
