<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Infrastructure\Http\ApiErrorResponse;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;

final class AdminTokenAuthenticator extends AbstractAuthenticator
{
    public function __construct(
        #[Autowire('%env(ADMIN_TOKEN)%')]
        private readonly string $adminToken,
    ) {
    }

    public function supports(Request $request): ?bool
    {
        return true;
    }

    public function authenticate(Request $request): Passport
    {
        $presented = trim((string) $request->headers->get('X-Admin-Token', ''));
        if ($this->adminToken === '' || $presented === '' || !hash_equals($this->adminToken, $presented)) {
            throw new CustomUserMessageAuthenticationException('Неверный токен администратора.');
        }

        return new SelfValidatingPassport(new UserBadge('admin', static fn (): ApiActor => new ApiActor('admin', ['ROLE_ADMIN'])));
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        return null;
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        return ApiErrorResponse::create('unauthorized', 'Неверный токен администратора.', Response::HTTP_UNAUTHORIZED);
    }
}
