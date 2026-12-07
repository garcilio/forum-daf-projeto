<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Forum;

use App\Application\Forum\PostQuestion\PostQuestionCommand;
use App\Application\Forum\PostQuestion\PostQuestionHandler;
use App\Domain\Identity\User\UserId;
use App\Infrastructure\Security\SecurityUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * AskQuestionController
 *
 * The "Ask a question" page: shows the form and posts the question of the signed in user.
 *
 * @package App\Infrastructure\Http\Forum
 */
final class AskQuestionController extends AbstractController
{
    public function __construct(private readonly PostQuestionHandler $postQuestion)
    {
    }

    /**
     * Shows the form, and posts the question when the form is submitted and valid.
     *
     * @return Response The form, or a redirect to the page of the new question.
     */
    #[Route('/questions/new', name: 'app_question_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function __invoke(#[CurrentUser] SecurityUser $me, Request $request): Response
    {
        $form = $this->createForm(AskQuestionFormType::class, new AskQuestionData());
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var AskQuestionData $data */
            $data = $form->getData();
            $question = ($this->postQuestion)(new PostQuestionCommand(
                trim((string) $data->title),
                trim((string) $data->body),
                UserId::fromString($me->userId()),
            ));

            $this->addFlash('success', 'Your question was posted.');

            return $this->redirectToRoute('app_question_show', ['id' => $question->questionId->value()]);
        }

        return $this->render('forum/new.html.twig', ['form' => $form], new Response(
            status: $form->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK,
        ));
    }
}
