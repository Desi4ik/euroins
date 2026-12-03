<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use App\Infrastructure\Security\ApiActor;
use Psr\Clock\ClockInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

#[AsEventListener(event: KernelEvents::CONTROLLER)]
final readonly class InsuranceCostRateLimitListener
{
    public function __construct(
        private RateLimiterFactoryInterface $insuranceCostLimiter,
        private TokenStorageInterface $tokenStorage,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(ControllerEvent $event): void
    {
        if (!$event->isMainRequest() || $event->getRequest()->attributes->get('_route') !== CalculationRequestGate::ROUTE) {
            return;
        }

        $user = $this->tokenStorage->getToken()?->getUser();
        if (!$user instanceof ApiActor) {
            return;
        }

        $limit = $this->insuranceCostLimiter->create($user->getUserIdentifier())->consume();
        if ($limit->isAccepted()) {
            return;
        }

        $seconds = max(1, $limit->getRetryAfter()->getTimestamp() - $this->clock->now()->getTimestamp());

        throw new TooManyRequestsHttpException($seconds, 'Превышен лимит запросов на расчёт.');
    }
}
