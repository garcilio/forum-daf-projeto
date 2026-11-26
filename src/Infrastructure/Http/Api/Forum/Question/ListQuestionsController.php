<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Api\Forum\Question;

use App\Application\Forum\ListQuestions\QuestionList;
use App\Application\Forum\ListQuestions\QuestionListQuery;
use App\Infrastructure\Http\Api\PageEncoder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;

/**
 * ListQuestionsController
 *
 * @package App\Infrastructure\Http\Api\Forum\Question
 */
final class ListQuestionsController extends AbstractController
{

    #[Route(path: '/api/questions', methods: ['GET'])]
    public function index(
        Request $request,
        QuestionList $questionList,
        PageEncoder $pages,
        #[MapQueryString(
            serializationContext: [AbstractNormalizer::FILTER_BOOL => false],
            validationFailedStatusCode: Response::HTTP_BAD_REQUEST,
        )]
        ListQuestionParameters $pageParams = new ListQuestionParameters()
    ): Response {

        $page = $questionList(new QuestionListQuery(
            $pageParams->page->toRequest(),
            $pageParams->filter->toFilter(),
        ));

        return new Response(
            $pages->encode(
                new QuestionViewCollection($page),
                $page,
                $request->getBaseUrl() . $request->getPathInfo(),
                $pageParams->toQuery(),
            ),
            Response::HTTP_OK,
            ['Content-Type' => 'application/vnd.api+json', 'Cache-Control' => 'no-store'],
        );
    }
}
