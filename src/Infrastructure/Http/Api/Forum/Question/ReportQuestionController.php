<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Api\Forum\Question;

use App\Application\Forum\ReportQuestion\QuestionReportDenied;
use App\Application\Forum\ReportQuestion\ReportQuestionCommand;
use App\Application\Forum\ReportQuestion\ReportQuestionHandler;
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

final class ReportQuestionController extends AbstractController
{
    #[Route(path: '/api/questions/{questionId}/reports', name: 'api_report_question', methods: ['POST'])]
    #[IsGranted('ROLE_OAUTH2_FORUM:WRITE')]
    public function __invoke(
        string $questionId,
        #[CurrentUser] SecurityUser $user,
        DocumentDecoder $documentDecoder,
        ReportQuestionHandler $reportQuestion,
    ): Response {
        try {
            $id = QuestionId::fromString($questionId);
        } catch (InvalidAggregateIdentifier $invalid) {
            throw $this->createNotFoundException($invalid->details(), $invalid);
        }

        /** @var ReportQuestionPayload $payload */
        $payload = $documentDecoder->decodeTo(ReportQuestionPayload::class);

        try {
            $reportQuestion(new ReportQuestionCommand(
                $id,
                UserId::fromString($user->userId()),
                $payload->reason,
            ));
        } catch (EntityNotFound $notFound) {
            throw $this->createNotFoundException($notFound->details(), $notFound);
        } catch (QuestionReportDenied $denied) {
            throw new AccessDeniedHttpException($denied->getMessage(), $denied);
        }

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}