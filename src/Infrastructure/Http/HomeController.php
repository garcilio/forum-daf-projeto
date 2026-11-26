<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http;

use App\Application\Forum\ListQuestions\QuestionList;
use App\Application\Forum\ListQuestions\QuestionListQuery;
use App\Application\Shared\PageRequest;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * HomeController
 *
 * @package App\Infrastructure\Http
 */
final class HomeController extends AbstractController
{
    /** How many of the latest questions the home page shows. */
    public const int RECENT_QUESTIONS = 5;

    public function __construct(private readonly QuestionList $questionList)
    {
    }

    /**
     * Shows the home page, with the latest questions.
     *
     * @return Response The rendered home page.
     */
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function __invoke(): Response
    {
        return $this->render('home/index.html.twig', [
            'questions' => ($this->questionList)(new QuestionListQuery(new PageRequest(1, self::RECENT_QUESTIONS))),
        ]);
    }
}
