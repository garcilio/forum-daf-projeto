<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Api\Forum\Tag;

use App\Application\Forum\CreateTag\CreateTagCommand;
use App\Application\Forum\CreateTag\CreateTagHandler;
use Slick\JSONAPI\Document\DocumentDecoder;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class CreateTagController
{
    #[Route('/api/tags', methods: ['POST'])]
    #[IsGranted('ROLE_OAUTH2_FORUM:WRITE')]
    public function __invoke(
        DocumentDecoder $decoder,
        CreateTagHandler $handler
    ): Response {
        $payload = $decoder->decodeTo(CreateTagPayload::class);

        $handler(new CreateTagCommand($payload->name));

        return new Response(status: Response::HTTP_CREATED);
    }
}
