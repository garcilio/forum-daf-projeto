<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Admin;

use App\Application\Identity\UserPromotion\PromoteUserCommand;
use App\Application\Identity\UserPromotion\PromoteUserHandler;
use App\Domain\Identity\Exception\BannedUserCannotBePromoted;
use App\Domain\Identity\User\UserId;
use App\Domain\Shared\Exception\EntityNotFound;
use App\Domain\Shared\Exception\InvalidAggregateIdentifier;
use App\Infrastructure\Security\SecurityUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * PromoteUserController
 *
 * The action of the edit page of a user where an admin promotes the user. An admin can not
 * change their own role, and a banned user can not be promoted.
 *
 * @package App\Infrastructure\Http\Admin
 */
final class PromoteUserController extends AbstractController
{
    public function __construct(private readonly PromoteUserHandler $promoteUser)
    {
    }

    /**
     * Promotes the user and goes back to the edit page of the user.
     *
     * @param string $id The identifier of the user.
     * @param Request $request The current request.
     *
     * @return Response A redirect to the edit page of the user.
     */
    #[Route('/admin/users/{id}/promote', name: 'admin_user_promote', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function __invoke(string $id, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('user_promote_' . $id, $request->request->getString('_token'))) {
            throw new AccessDeniedHttpException('The security token is not valid.');
        }

        try {
            $userId = UserId::fromString($id);
        } catch (InvalidAggregateIdentifier $invalid) {
            throw $this->createNotFoundException($invalid->details(), $invalid);
        }

        $me = $this->getUser();
        if ($me instanceof SecurityUser && $userId->value() === $me->userId()) {
            throw new AccessDeniedHttpException("You can't change your own role.");
        }

        try {
            ($this->promoteUser)(new PromoteUserCommand($userId));
        } catch (EntityNotFound $notFound) {
            throw $this->createNotFoundException($notFound->details(), $notFound);
        } catch (BannedUserCannotBePromoted $banned) {
            $this->addFlash('error', $banned->details());

            return $this->redirectToRoute('admin_user_edit', ['id' => $userId->value()]);
        }

        $this->addFlash('success', 'The user was promoted.');

        return $this->redirectToRoute('admin_user_edit', ['id' => $userId->value()]);
    }
}
