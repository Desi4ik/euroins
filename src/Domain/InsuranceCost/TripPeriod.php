<?php

declare(strict_types=1);

namespace App\Domain\InsuranceCost;

use App\Domain\Exception\InvalidInput;

/**
 * Даты сравниваются в UTC, чтобы переход на летнее время не менял число дней.
 * Считаются оба конца: с 1 по 3 октября это 3 дня, один день — это равные даты.
 */
final readonly class TripPeriod
{
    private function __construct(
        public \DateTimeImmutable $start,
        public \DateTimeImmutable $end,
    ) {
    }

    public static function between(string $start, string $end): self
    {
        $startDate = self::date($start);
        $endDate = self::date($end);
        if ($endDate < $startDate) {
            throw InvalidInput::because('invalid_trip', 'Дата начала не может быть позже даты окончания.');
        }

        return new self($startDate, $endDate);
    }

    public function days(): int
    {
        $days = $this->start->diff($this->end)->days;
        if ($days === false) {
            throw InvalidInput::because('invalid_trip', 'Не удалось вычислить длительность поездки.');
        }

        return $days + 1;
    }

    private static function date(string $value): \DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value, new \DateTimeZone('UTC'));
        $errors = \DateTimeImmutable::getLastErrors();
        $failed = !$date instanceof \DateTimeImmutable
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format('Y-m-d') !== $value;

        if ($failed) {
            throw InvalidInput::because('invalid_date', 'Дата поездки должна быть в формате YYYY-MM-DD.');
        }

        return $date;
    }
}
