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
use App\Domain\Identity\User\UserId;
use App\Infrastructure\Security\SecurityUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * ActivityController
 *
 * "My activity": the profile of the signed in user and the questions they posted, the
 * newest first.
 *
 * @package App\Infrastructure\Http\Forum
 */
final class ActivityController extends AbstractController
{
    public function __construct(private readonly QuestionList $questionList)
    {
    }

    /**
     * Shows the activity of the signed in user.
     *
     * @return Response The rendered page.
     */
    #[Route('/activity', name: 'app_activity', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function __invoke(
        #[CurrentUser] SecurityUser $me,
        #[MapQueryString(validationFailedStatusCode: Response::HTTP_BAD_REQUEST)]
        QuestionListParameters $parameters = new QuestionListParameters(),
    ): Response {
        return $this->render('forum/activity.html.twig', [
            'questions' => ($this->questionList)($parameters->toQuery(UserId::fromString($me->userId()))),
        ]);
    }
}
