<?php

declare(strict_types=1);

namespace App\Controller;

use App\Application\Access\IssueApiKeyHandler;
use App\Application\Access\RevokeApiKeyHandler;
use App\Controller\Request\IssueApiKeyRequest;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

final class AccessKeyController
{
    #[Route('/api/v1/access-keys', name: 'access_key_issue', methods: ['POST'])]
    public function issue(
        #[MapRequestPayload(
            acceptFormat: 'json',
            serializationContext: [
                DenormalizerInterface::COLLECT_DENORMALIZATION_ERRORS => true,
                AbstractObjectNormalizer::ALLOW_EXTRA_ATTRIBUTES => false,
            ],
        )]
        IssueApiKeyRequest $request,
        IssueApiKeyHandler $handler,
    ): JsonResponse {
        $issued = $handler->handle($request->name, $request->ttlDays);

        return new JsonResponse([
            'id' => $issued->id,
            'key' => $issued->plainKey,
            'prefix' => $issued->prefix,
            'expiresAt' => $issued->expiresAt?->format(\DATE_ATOM),
        ], 201);
    }

    #[Route('/api/v1/access-keys/{id}', name: 'access_key_revoke', methods: ['DELETE'])]
    public function revoke(string $id, RevokeApiKeyHandler $handler): JsonResponse
    {
        $handler->handle($id);

        return new JsonResponse(null, 204);
    }
}
