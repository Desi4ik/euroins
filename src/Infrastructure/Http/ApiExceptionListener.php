<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use App\Domain\Exception\DomainException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Serializer\Exception\ExtraAttributesException;
use Symfony\Component\Serializer\Exception\NotNormalizableValueException;
use Symfony\Component\Serializer\Exception\PartialDenormalizationException;
use Symfony\Component\Validator\Exception\ValidationFailedException;

final class ApiExceptionListener
{
    /**
     * До штатного лога ядра: доменные и разборные ошибки становятся HttpException,
     * иначе Symfony пишет их как critical, хотя клиенту это 4xx.
     */
    #[AsEventListener(event: KernelEvents::EXCEPTION, priority: 16)]
    public function normalize(ExceptionEvent $event): void
    {
        if (!$this->isApi($event)) {
            return;
        }

        $throwable = $event->getThrowable();
        if ($throwable instanceof DomainException) {
            $event->setThrowable(new HttpException($throwable->status(), $throwable->getMessage(), $throwable));

            return;
        }

        if ($throwable instanceof ExtraAttributesException || $throwable instanceof NotNormalizableValueException) {
            $event->setThrowable(new HttpException(422, 'Некорректное тело запроса.', $throwable));
        }
    }

    #[AsEventListener(event: KernelEvents::EXCEPTION, priority: -64)]
    public function render(ExceptionEvent $event): void
    {
        if (!$this->isApi($event) || $event->hasResponse()) {
            return;
        }

        $event->setResponse($this->toResponse($event->getThrowable()));
        $event->stopPropagation();
    }

    private function isApi(ExceptionEvent $event): bool
    {
        return str_starts_with($event->getRequest()->getPathInfo(), '/api/');
    }

    private function toResponse(\Throwable $throwable): JsonResponse
    {
        $previous = $throwable->getPrevious();
        if ($throwable instanceof HttpException && $previous instanceof DomainException) {
            return ApiErrorResponse::create(
                $previous->errorCode(),
                $previous->getMessage(),
                $throwable->getStatusCode(),
                headers: $throwable->getHeaders(),
            );
        }

        if ($throwable instanceof HttpException && $previous instanceof ValidationFailedException) {
            return ApiErrorResponse::fromViolations($previous->getViolations(), $throwable->getStatusCode());
        }

        if ($throwable instanceof HttpException && $previous instanceof PartialDenormalizationException) {
            return $this->fromDenormalization($previous, $throwable->getStatusCode());
        }

        $extraAttributes = $throwable instanceof ExtraAttributesException
            ? $throwable
            : ($previous instanceof ExtraAttributesException ? $previous : null);
        if ($extraAttributes instanceof ExtraAttributesException) {
            $details = [];
            foreach ($extraAttributes->getExtraAttributes() as $attribute) {
                $details[] = ['field' => $attribute, 'message' => 'Поле не ожидается.'];
            }

            return ApiErrorResponse::create('invalid_request', 'Некорректное тело запроса.', 422, $details);
        }

        $typeError = $throwable instanceof NotNormalizableValueException
            ? $throwable
            : ($previous instanceof NotNormalizableValueException ? $previous : null);
        if ($typeError instanceof NotNormalizableValueException) {
            return ApiErrorResponse::create('invalid_request', 'Некорректное тело запроса.', 422, [[
                'field' => $typeError->getPath() ?? '',
                'message' => 'Некорректный тип или значение поля.',
            ]]);
        }

        if ($throwable instanceof HttpExceptionInterface) {
            $status = $throwable->getStatusCode();
            $headers = $throwable instanceof HttpException ? $throwable->getHeaders() : [];

            return ApiErrorResponse::create($this->code($status), $this->message($status), $status, headers: $headers);
        }

        return ApiErrorResponse::create('server_error', 'Внутренняя ошибка сервера.', 500);
    }

    private function fromDenormalization(PartialDenormalizationException $exception, int $status): JsonResponse
    {
        $details = [];
        foreach ($exception->getNotNormalizableValueErrors() as $error) {
            $details[] = [
                'field' => $error->getPath() ?? '',
                'message' => 'Некорректный тип или значение поля.',
            ];
        }

        foreach ($exception->getExtraAttributesError()?->getExtraAttributes() ?? [] as $attribute) {
            $details[] = ['field' => $attribute, 'message' => 'Поле не ожидается.'];
        }

        return ApiErrorResponse::create('invalid_request', 'Некорректное тело запроса.', $status, $details);
    }

    private function code(int $status): string
    {
        return match ($status) {
            401 => 'unauthorized',
            403 => 'forbidden',
            404 => 'not_found',
            415 => 'unsupported_media_type',
            429 => 'rate_limited',
            default => $status >= 500 ? 'server_error' : 'invalid_request',
        };
    }

    private function message(int $status): string
    {
        return match ($status) {
            400 => 'Некорректное тело запроса.',
            401 => 'Требуется аутентификация.',
            403 => 'Недостаточно прав.',
            404 => 'Ресурс не найден.',
            415 => 'Ожидается JSON (Content-Type: application/json).',
            429 => 'Превышен лимит запросов на расчёт.',
            default => $status >= 500 ? 'Внутренняя ошибка сервера.' : 'Ошибка запроса.',
        };
    }
}
