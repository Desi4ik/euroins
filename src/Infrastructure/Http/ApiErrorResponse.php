<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Validator\ConstraintViolationInterface;
use Symfony\Component\Validator\ConstraintViolationListInterface;

final class ApiErrorResponse
{
    /**
     * @param list<array{field: string, message: string}> $details
     * @param array<string, string|int>                   $headers
     */
    public static function create(string $error, string $message, int $status, array $details = [], array $headers = []): JsonResponse
    {
        $payload = ['error' => $error, 'message' => $message];
        if ($details !== []) {
            $payload['details'] = $details;
        }

        return new JsonResponse($payload, $status, $headers);
    }

    public static function fromViolations(ConstraintViolationListInterface $violations, int $status): JsonResponse
    {
        $details = [];
        foreach ($violations as $violation) {
            $details[] = [
                'field' => $violation->getPropertyPath(),
                'message' => self::message($violation),
            ];
        }

        return self::create('validation_failed', 'Входные данные не прошли проверку.', $status, $details);
    }

    /**
     * Шаблоны валидатора приходят по-английски. Наружу отдаём русские формулировки.
     */
    private static function message(ConstraintViolationInterface $violation): string
    {
        return match ($violation->getMessageTemplate()) {
            'This value should be of type {{ type }}.' => 'Ожидается тип '.implode('|', (array) ($violation->getParameters()['{{ type }}'] ?? '')).'.',
            'This value was of an unexpected type.' => 'Некорректный тип значения.',
            'This attribute was not expected.' => 'Поле не ожидается.',
            default => $violation->getMessage(),
        };
    }
}
