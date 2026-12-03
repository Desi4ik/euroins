<?php

declare(strict_types=1);

namespace App\Controller\Request;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class CalculateInsuranceCostRequest
{
    public function __construct(
        #[Assert\NotNull(message: 'Укажите страховую сумму.')]
        #[Assert\Positive(message: 'Страховая сумма должна быть положительной.')]
        public int $insuredSum,
        #[Assert\NotBlank(message: 'Укажите дату начала поездки.')]
        #[Assert\Date(message: 'Дата начала поездки должна быть в формате YYYY-MM-DD.')]
        public string $startDate,
        #[Assert\NotBlank(message: 'Укажите дату окончания поездки.')]
        #[Assert\Date(message: 'Дата окончания поездки должна быть в формате YYYY-MM-DD.')]
        public string $endDate,
        #[Assert\NotBlank(message: 'Укажите код валюты.')]
        #[Assert\Regex(pattern: '/^[A-Za-z]{3}$/', message: 'Код валюты должен состоять из 3 букв.')]
        public string $currency,
    ) {
    }
}
