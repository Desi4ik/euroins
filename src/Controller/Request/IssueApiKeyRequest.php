<?php

declare(strict_types=1);

namespace App\Controller\Request;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class IssueApiKeyRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'Укажите имя ключа.')]
        #[Assert\Length(max: 120, maxMessage: 'Имя ключа не длиннее 120 символов.')]
        public string $name,
        #[Assert\Positive(message: 'Срок жизни ключа должен быть положительным числом дней.')]
        public ?int $ttlDays = null,
    ) {
    }
}
