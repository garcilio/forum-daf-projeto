<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Api\Forum\Question;

use App\Application\Forum\ChangeQuestion\ChangeQuestionCommand;
use App\Application\Forum\ChangeQuestion\ChangeQuestionHandler;
use App\Application\Forum\ChangeQuestion\QuestionChangeDenied;
use App\Domain\Forum\Question\QuestionId;
use App\Domain\Identity\User\UserId;
use App\Domain\Shared\Exception\EntityNotFound;
use App\Domain\Shared\Exception\InvalidAggregateIdentifier;
use App\Infrastructure\Security\SecurityUser;
use Slick\JSONAPI\Document\DocumentDecoder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class ChangeQuestionController extends AbstractController
{
    #[Route(path: '/api/questions/{questionId}', name: 'api_change_question', methods: ['PATCH'])]
    #[IsGranted('ROLE_OAUTH2_FORUM:WRITE')]
    public function __invoke(
        string $questionId,
        #[CurrentUser] SecurityUser $user,
        DocumentDecoder $documentDecoder,
        ChangeQuestionHandler $changeQuestion,
    ): Response {
        try {
            $id = QuestionId::fromString($questionId);
        } catch (InvalidAggregateIdentifier $invalid) {
            throw $this->createNotFoundException($invalid->details(), $invalid);
        }

        /** @var ChangeQuestionPayload $payload */
        $payload = $documentDecoder->decodeTo(ChangeQuestionPayload::class);

        try {
            $changeQuestion(new ChangeQuestionCommand(
                $id,
                UserId::fromString($user->userId()),
                $payload->title,
                $payload->body,
            ));
        } catch (EntityNotFound $notFound) {
            throw $this->createNotFoundException($notFound->details(), $notFound);
        } catch (QuestionChangeDenied $denied) {
            throw new AccessDeniedHttpException($denied->getMessage(), $denied);
        }

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
