<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Forum;

use App\Application\Forum\ListQuestions\QuestionFilter;
use App\Application\Forum\ListQuestions\QuestionList;
use App\Application\Forum\ListQuestions\QuestionListQuery;
use App\Application\Shared\PageRequest;
use App\Domain\Identity\User\UserId;
use App\Infrastructure\Security\SecurityUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;

/**
 * QuestionListController
 *
 * The list of every question, the newest first, searched by text.
 *
 * @package App\Infrastructure\Http\Forum
 */
final class QuestionListController extends AbstractController
{
    public function __construct(private readonly QuestionList $questionList)
    {
    }

    /**
     * Shows a page of the questions.
     *
     * @return Response The rendered page.
     */
    #[Route('/questions', name: 'app_questions', methods: ['GET'])]
    public function __invoke(
        #[MapQueryString(validationFailedStatusCode: Response::HTTP_BAD_REQUEST)]
        QuestionListParameters $parameters = new QuestionListParameters(),
    ): Response {
        $me = $this->getUser();

        return $this->render('forum/questions.html.twig', [
            'questions' => ($this->questionList)($parameters->toQuery()),
            'query' => $parameters->q,
            // "Your activity": only the total is needed, so the smallest page.
            'myQuestions' => !$me instanceof SecurityUser ? null : ($this->questionList)(new QuestionListQuery(
                new PageRequest(1, 1),
                new QuestionFilter(owner: UserId::fromString($me->userId())),
            ))->pagination()->total,
        ]);
    }
}
