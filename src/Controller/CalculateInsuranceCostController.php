<?php

declare(strict_types=1);

namespace App\Controller;

use App\Application\InsuranceCost\CalculateInsuranceCost;
use App\Application\InsuranceCost\CalculateInsuranceCostHandler;
use App\Application\InsuranceCost\InsuranceCostPresenter;
use App\Controller\Request\CalculateInsuranceCostRequest;
use App\Infrastructure\Http\CalculationRequestGate;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

final class CalculateInsuranceCostController
{
    #[Route(CalculationRequestGate::PATH, name: CalculationRequestGate::ROUTE, methods: ['POST'])]
    public function __invoke(
        #[MapRequestPayload(
            acceptFormat: 'json',
            serializationContext: [
                DenormalizerInterface::COLLECT_DENORMALIZATION_ERRORS => true,
                AbstractObjectNormalizer::ALLOW_EXTRA_ATTRIBUTES => false,
            ],
        )]
        CalculateInsuranceCostRequest $request,
        CalculateInsuranceCostHandler $handler,
        InsuranceCostPresenter $presenter,
    ): JsonResponse {
        $quote = $handler->handle(new CalculateInsuranceCost(
            $request->insuredSum,
            $request->startDate,
            $request->endDate,
            $request->currency,
        ));

        return new JsonResponse($presenter->json($quote), 200, [], true);
    }
}
