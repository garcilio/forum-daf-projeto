<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Api\Forum\Question;

use App\Application\Forum\RemoveQuestion\QuestionRemovalDenied;
use App\Application\Forum\RemoveQuestion\RemoveQuestionCommand;
use App\Application\Forum\RemoveQuestion\RemoveQuestionHandler;
use App\Domain\Forum\Question\QuestionId;
use App\Domain\Identity\User\UserId;
use App\Domain\Shared\Exception\EntityNotFound;
use App\Domain\Shared\Exception\InvalidAggregateIdentifier;
use App\Infrastructure\Security\SecurityUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class RemoveQuestionController extends AbstractController
{
    #[Route(path: '/api/questions/{questionId}', name: 'api_remove_question', methods: ['DELETE'])]
    #[IsGranted('ROLE_OAUTH2_FORUM:WRITE')]
    public function __invoke(
        string $questionId,
        #[CurrentUser] SecurityUser $user,
        RemoveQuestionHandler $removeQuestion,
    ): Response {
        try {
            $id = QuestionId::fromString($questionId);
        } catch (InvalidAggregateIdentifier $invalid) {
            throw $this->createNotFoundException($invalid->details(), $invalid);
        }

        try {
            $removeQuestion(new RemoveQuestionCommand(
                $id,
                UserId::fromString($user->userId()),
                $this->isGranted('ROLE_ADMIN'),
            ));
        } catch (EntityNotFound $notFound) {
            throw $this->createNotFoundException($notFound->details(), $notFound);
        } catch (QuestionRemovalDenied $denied) {
            throw new AccessDeniedHttpException($denied->getMessage(), $denied);
        }

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}