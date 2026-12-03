<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use App\Domain\Exception\DomainException;
use App\Domain\InsuranceCost\InsuranceCostConfig;
use App\Domain\InsuranceCost\InsuranceProductPolicy;
use App\Domain\InsuranceCost\InsuredSum;
use App\Domain\InsuranceCost\TripPeriod;
use App\Infrastructure\InsuranceCost\ConfigurableDailyCoefficientCatalog;

/**
 * Отсев мусора до ядра Symfony. Контейнер, база и ЦБ здесь не поднимаются:
 * читается только config/insurance_cost.php и проверяется форма JSON.
 * Чужие маршруты не трогаем — их тело дальше отдаёт фабрика Request.
 */
final class CalculationRequestGate
{
    public const string PATH = '/api/v1/insurance/cost';

    public const string ROUTE = 'insurance_cost_calculate';

    private const int MAX_BODY_BYTES = 8192;

    /**
     * @return array{status: int, body: string}|null null — запрос можно отдать ядру
     */
    public static function reject(string $method, string $path, string $contentType, string $body): ?array
    {
        if ($method !== 'POST' || $path !== self::PATH) {
            return null;
        }

        if (!str_contains(strtolower($contentType), 'application/json')) {
            return self::deny(415, 'unsupported_media_type', 'Ожидается JSON (Content-Type: application/json).');
        }

        if (strlen($body) > self::MAX_BODY_BYTES) {
            return self::deny(413, 'payload_too_large', 'Тело запроса слишком большое.');
        }

        try {
            $decoded = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return self::deny(400, 'invalid_json', 'Некорректный JSON.');
        }

        if (!is_array($decoded) || array_is_list($decoded)) {
            return self::deny(422, 'invalid_request', 'Ожидается JSON-объект.');
        }

        $shape = self::shape($decoded);
        if ($shape !== null) {
            return $shape;
        }

        try {
            $config = InsuranceCostConfig::fromFile();
            TripPeriod::between($decoded['startDate'], $decoded['endDate']);
            $insuredSum = new InsuredSum($decoded['insuredSum']);
            (new InsuranceProductPolicy($config))->requireCurrency($decoded['currency']);
            (new ConfigurableDailyCoefficientCatalog($config))->forInsuredSum($insuredSum);
        } catch (DomainException $exception) {
            return self::deny($exception->status(), $exception->errorCode(), $exception->getMessage());
        }

        return null;
    }

    /**
     * @param array<mixed> $decoded
     *
     * @return array{status: int, body: string}|null
     */
    private static function shape(array $decoded): ?array
    {
        $required = ['insuredSum', 'startDate', 'endDate', 'currency'];
        $details = [];
        foreach (array_diff(array_keys($decoded), $required) as $field) {
            $details[] = ['field' => (string) $field, 'message' => 'Поле не ожидается.'];
        }
        foreach (array_diff($required, array_keys($decoded)) as $field) {
            $details[] = ['field' => $field, 'message' => 'Поле обязательно.'];
        }
        if ($details !== []) {
            return self::deny(422, 'invalid_request', 'Некорректное тело запроса.', $details);
        }

        if (!is_int($decoded['insuredSum'])) {
            $details[] = ['field' => 'insuredSum', 'message' => 'Ожидается целое число.'];
        }
        if (!is_string($decoded['startDate'])) {
            $details[] = ['field' => 'startDate', 'message' => 'Ожидается строка YYYY-MM-DD.'];
        }
        if (!is_string($decoded['endDate'])) {
            $details[] = ['field' => 'endDate', 'message' => 'Ожидается строка YYYY-MM-DD.'];
        }
        if (!is_string($decoded['currency'])) {
            $details[] = ['field' => 'currency', 'message' => 'Ожидается строка из 3 букв.'];
        }

        return $details === [] ? null : self::deny(422, 'invalid_request', 'Некорректное тело запроса.', $details);
    }

    /**
     * @param list<array{field: string, message: string}> $details
     *
     * @return array{status: int, body: string}
     */
    private static function deny(int $status, string $error, string $message, array $details = []): array
    {
        $payload = ['error' => $error, 'message' => $message];
        if ($details !== []) {
            $payload['details'] = $details;
        }

        return [
            'status' => $status,
            'body' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ];
    }
}
