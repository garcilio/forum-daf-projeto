<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Api\Users;

use App\Application\Identity\ListUsers\ListUsers;
use App\Application\Identity\ListUsers\ListUsersQuery;
use App\Infrastructure\Http\Api\PageEncoder;
use App\Infrastructure\JsonApi\Identity\UsersCollection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;

/**
 * UsersController
 *
 * Lists the users, a page at a time, for the admins. The names need the `profile` scope and
 * the email addresses also need the `email` scope.
 *
 * Narrow the list down with `filter[text]`, `filter[admin]` and `filter[banned]`, sort it with
 * `sort` (the names, by default) and pick the page with `page[number]` and `page[size]`.
 *
 * @package App\Infrastructure\Http\Api\Users
 */
final class UsersController extends AbstractController
{
    public function __construct(
        private readonly ListUsers $listUsers,
        private readonly PageEncoder $pages,
    ) {
    }

    #[Route('/api/users', name: 'api_users', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    #[IsGranted('ROLE_OAUTH2_PROFILE')]
    public function __invoke(
        Request $request,
        // The framework reads "maybe" as no flag at all unless filter_bool is off: a mistyped
        // filter[banned]=ture would show everyone. With it off, only true, false, 1 and 0 pass.
        #[MapQueryString(
            serializationContext: [AbstractNormalizer::FILTER_BOOL => false],
            validationFailedStatusCode: Response::HTTP_BAD_REQUEST,
        )]
        ListUsersParameters $parameters = new ListUsersParameters(),
    ): Response {
        $page = ($this->listUsers)(new ListUsersQuery(
            $parameters->filter->toFilter(),
            $parameters->page->toRequest(),
            $this->isGranted('ROLE_OAUTH2_EMAIL'),
            $parameters->toSort(),
        ));

        return new Response(
            $this->pages->encode(
                new UsersCollection($page),
                $page,
                $request->getBaseUrl() . $request->getPathInfo(),
                $parameters->toQuery(),
            ),
            Response::HTTP_OK,
            ['Content-Type' => 'application/vnd.api+json', 'Cache-Control' => 'no-store'],
        );
    }
}
