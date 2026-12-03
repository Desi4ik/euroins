<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Domain\Access\ApiKeyStore;
use App\Infrastructure\Http\ApiErrorResponse;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;

final class ApiKeyAuthenticator extends AbstractAuthenticator
{
    public function __construct(
        private readonly ApiKeyStore $keys,
        private readonly ClockInterface $clock,
    ) {
    }

    public function supports(Request $request): ?bool
    {
        return true;
    }

    public function authenticate(Request $request): Passport
    {
        $key = trim((string) $request->headers->get('X-Api-Key', ''));
        if ($key === '' || strlen($key) > 200) {
            throw new CustomUserMessageAuthenticationException('Нужен заголовок X-Api-Key.');
        }

        // В токене лежит префикс ключа. Сам секрет в токене не хранится.
        return new SelfValidatingPassport(new UserBadge(substr($key, 0, 11), function () use ($key): ApiActor {
            $credential = $this->keys->findValid($key, $this->clock->now());
            if ($credential === null) {
                throw new CustomUserMessageAuthenticationException('Неверный ключ доступа.');
            }

            return new ApiActor($credential->id, ['ROLE_API']);
        }));
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        return null;
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        return ApiErrorResponse::create('unauthorized', $exception->getMessage() !== '' ? $exception->getMessage() : 'Требуется аутентификация.', Response::HTTP_UNAUTHORIZED);
    }
}
