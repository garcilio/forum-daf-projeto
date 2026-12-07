<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Api\Forum\Question;

use App\Application\Forum\VoteQuestion\QuestionAlreadyVoted;
use App\Application\Forum\VoteQuestion\QuestionVoteDenied;
use App\Application\Forum\VoteQuestion\VoteQuestionCommand;
use App\Application\Forum\VoteQuestion\VoteQuestionHandler;
use App\Domain\Forum\Question\QuestionId;
use App\Domain\Forum\Question\VoteIntention;
use App\Domain\Identity\User\UserId;
use App\Domain\Shared\Exception\EntityNotFound;
use App\Domain\Shared\Exception\InvalidAggregateIdentifier;
use App\Infrastructure\Security\SecurityUser;
use Slick\JSONAPI\Document\DocumentDecoder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class VoteQuestionController extends AbstractController
{
    #[Route(path: '/api/questions/{questionId}/votes', name: 'api_vote_question', methods: ['POST'])]
    #[IsGranted('ROLE_OAUTH2_FORUM:WRITE')]
    public function __invoke(
        string $questionId,
        #[CurrentUser] SecurityUser $user,
        DocumentDecoder $documentDecoder,
        VoteQuestionHandler $voteQuestion,
    ): Response {
        try {
            $id = QuestionId::fromString($questionId);
        } catch (InvalidAggregateIdentifier $invalid) {
            throw $this->createNotFoundException($invalid->details(), $invalid);
        }

        /** @var VoteQuestionPayload $payload */
        $payload = $documentDecoder->decodeTo(VoteQuestionPayload::class);
        $intention = VoteIntention::tryFrom($payload->intention);
        if ($intention === null) {
            throw new BadRequestHttpException('Vote intention must be "up" or "down".');
        }

        try {
            $voteQuestion(new VoteQuestionCommand(
                $id,
                UserId::fromString($user->userId()),
                $intention,
            ));
        } catch (EntityNotFound $notFound) {
            throw $this->createNotFoundException($notFound->details(), $notFound);
        } catch (QuestionVoteDenied $denied) {
            throw new AccessDeniedHttpException($denied->getMessage(), $denied);
        } catch (QuestionAlreadyVoted $alreadyVoted) {
            throw new ConflictHttpException($alreadyVoted->getMessage(), $alreadyVoted);
        }

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}