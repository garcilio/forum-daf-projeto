<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Forum;

use App\Application\Forum\ListQuestions\QuestionList;
use App\Application\Forum\ListQuestions\QuestionListQuery;
use App\Application\Forum\QuestionView;
use App\Application\Forum\ReadQuestion\ReadQuestion;
use App\Application\Shared\PageRequest;
use App\Application\Forum\ReadQuestion\ReadQuestionQuery;
use App\Domain\Forum\Question\QuestionId;
use App\Domain\Shared\Exception\EntityNotFound;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

/**
 * QuestionController
 *
 * The page of a question, with the latest other questions beside it.
 *
 * @package App\Infrastructure\Http\Forum
 */
final class QuestionController extends AbstractController
{
    /** How many other questions the "Recent questions" box shows. */
    public const int RECENT_QUESTIONS = 3;

    public function __construct(
        private readonly ReadQuestion $readQuestion,
        private readonly QuestionList $questionList,
    ) {
    }

    /**
     * Shows a question.
     *
     * @param string $id The identifier of the question. Anything but a UUID does not match the route.
     *
     * @return Response The rendered page.
     */
    #[Route('/questions/{id}', name: 'app_question_show', requirements: ['id' => Requirement::UUID], methods: ['GET'])]
    public function __invoke(string $id): Response
    {
        try {
            $question = ($this->readQuestion)(new ReadQuestionQuery(QuestionId::fromString($id)));
        } catch (EntityNotFound $notFound) {
            throw $this->createNotFoundException($notFound->details(), $notFound);
        }

        // One more than shown, in case the question itself is among the latest.
        $recent = ($this->questionList)(new QuestionListQuery(new PageRequest(1, self::RECENT_QUESTIONS + 1)));
        $others = array_filter(
            $recent->items(),
            static fn (QuestionView $other): bool => !$other->questionId->equalsTo($question->questionId),
        );

        return $this->render('forum/show.html.twig', [
            'question' => $question,
            'recent' => array_slice(array_values($others), 0, self::RECENT_QUESTIONS),
        ]);
    }
}
