<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Admin;

use App\Application\Identity\CountUsers\CountUsers;
use App\Application\Identity\CountUsers\CountUsersQuery;
use App\Application\Identity\ListUsers\ListUsers;
use App\Application\Identity\ListUsers\ListUsersQuery;
use App\Application\Shared\PageRequest;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * UserListController
 *
 * The users page of the administration, for the admins: the list, filtered by role and
 * searched by text, with the totals on top.
 *
 * @package App\Infrastructure\Http\Admin
 */
final class UserListController extends AbstractController
{
    public function __construct(
        private readonly ListUsers $listUsers,
        private readonly CountUsers $countUsers,
    ) {
    }

    /**
     * Shows the users page.
     *
     * @return Response The rendered page.
     */
    #[Route('/admin/users', name: 'admin_user_index', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function __invoke(
        #[MapQueryString(validationFailedStatusCode: Response::HTTP_BAD_REQUEST)]
        UserListParameters $parameters = new UserListParameters(),
    ): Response {
        // The admins see the email addresses. The design has no pager: one page, the biggest.
        $page = ($this->listUsers)(new ListUsersQuery(
            $parameters->toFilter(),
            new PageRequest(size: PageRequest::MAX_SIZE),
            withEmail: true,
        ));

        return $this->render('admin/users/index.html.twig', [
            'users' => $page->items(),
            'stats' => ($this->countUsers)(new CountUsersQuery()),
            'filter' => $parameters->filter,
            'query' => $parameters->q,
        ]);
    }
}
