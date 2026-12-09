<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Forum;

use App\Application\Forum\ChangeQuestion\ChangeQuestionCommand;
use App\Application\Forum\ChangeQuestion\ChangeQuestionHandler;
use App\Application\Forum\ChangeQuestion\QuestionChangeDenied;
use App\Application\Forum\ReadQuestion\ReadQuestion;
use App\Application\Forum\ReadQuestion\ReadQuestionQuery;
use App\Domain\Forum\Question\QuestionId;
use App\Domain\Identity\User\UserId;
use App\Domain\Shared\Exception\EntityNotFound;
use App\Domain\Shared\Exception\InvalidAggregateIdentifier;
use App\Infrastructure\Security\SecurityUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class EditQuestionController extends AbstractController
{
    public function __construct(
        private readonly ReadQuestion $readQuestion,
        private readonly ChangeQuestionHandler $changeQuestion,
    ) {
    }

    #[Route('/questions/{id}/edit', name: 'app_question_edit', requirements: ['id' => Requirement::UUID], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function __invoke(string $id, #[CurrentUser] SecurityUser $me, Request $request): Response
    {
        try {
            $questionId = QuestionId::fromString($id);
            $question = ($this->readQuestion)(new ReadQuestionQuery($questionId));
        } catch (InvalidAggregateIdentifier $invalid) {
            throw $this->createNotFoundException($invalid->details(), $invalid);
        } catch (EntityNotFound $notFound) {
            throw $this->createNotFoundException($notFound->details(), $notFound);
        }

        $actorId = UserId::fromString($me->userId());
        if (!$question->user->id->equalsTo($actorId)) {
            throw $this->createAccessDeniedException('Only the question owner can edit it.');
        }

        $data = new AskQuestionData();
        $data->title = $question->title;
        $data->body = $question->body;
        $form = $this->createForm(AskQuestionFormType::class, $data);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var AskQuestionData $data */
            $data = $form->getData();

            try {
                ($this->changeQuestion)(new ChangeQuestionCommand(
                    $questionId,
                    $actorId,
                    trim((string) $data->title),
                    trim((string) $data->body),
                ));
            } catch (EntityNotFound $notFound) {
                throw $this->createNotFoundException($notFound->details(), $notFound);
            } catch (QuestionChangeDenied $denied) {
                throw $this->createAccessDeniedException($denied->getMessage(), $denied);
            }

            $this->addFlash('success', 'Your question was updated.');

            return $this->redirectToRoute('app_question_show', ['id' => $questionId->value()]);
        }

        return $this->render('forum/edit.html.twig', [
            'form' => $form,
            'question' => $question,
        ], new Response(status: $form->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }
}