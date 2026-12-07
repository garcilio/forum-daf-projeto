<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Api\Forum\Question;

use App\Application\Forum\ChangeQuestion\ChangeQuestionCommand;
use App\Application\Forum\ChangeQuestion\ChangeQuestionHandler;
use App\Domain\Identity\User\UserId;
use App\Infrastructure\Security\SecurityUser;
use Slick\JSONAPI\Document\DocumentDecoder;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class ChangeQuestionController
{
    #[Route('/api/questions/{questionId}', methods: ['PATCH'])]
    #[IsGranted('ROLE_USER')]
    public function index(
        DocumentDecoder $documentDecoder,
        ChangeQuestionHandler $changeQuestionHandler,
        #[CurrentUser] SecurityUser $user,
    ): Response {
        $command = $documentDecoder->decodeTo(ChangeQuestionCommand::class);

        $changeQuestionHandler(new ChangeQuestionCommand(
            $command->title,
            $command->body,
            $command->questionId,
            UserId::fromString($user->userId())
        ));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
