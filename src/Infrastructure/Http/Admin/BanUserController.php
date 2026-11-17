<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Admin;

use App\Application\Identity\BanUser\BanUserCommand;
use App\Application\Identity\BanUser\BanUserHandler;
use App\Application\Identity\GetUser\GetUser;
use App\Application\Identity\GetUser\GetUserQuery;
use App\Domain\Identity\Exception\InvalidBanReason;
use App\Domain\Identity\User\UserId;
use App\Domain\Shared\Exception\EntityNotFound;
use App\Domain\Shared\Exception\InvalidAggregateIdentifier;
use App\Infrastructure\Security\SecurityUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * BanUserController
 *
 * The action of the edit page of a user where an admin bans the user. A ban is permanent, and
 * an admin can not ban themselves. When the reason is not valid the edit page is shown again,
 * with what was typed and what is wrong with it.
 *
 * @package App\Infrastructure\Http\Admin
 */
final class BanUserController extends AbstractController
{
    public function __construct(
        private readonly BanUserHandler $banUser,
        private readonly GetUser $getUser,
    ) {
    }

    /**
     * Bans the user and goes back to the edit page of the user.
     *
     * @param string $id The identifier of the user.
     * @param Request $request The current request.
     * @param BanUserPayload $payload What the form of the ban sent.
     *
     * @return Response A redirect to the edit page of the user, or that page with the error of
     *                  the reason when the reason is not valid.
     */
    #[Route('/admin/users/{id}/ban', name: 'admin_user_ban', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function __invoke(string $id, Request $request, #[MapRequestPayload] BanUserPayload $payload): Response
    {
        if (!$this->isCsrfTokenValid('user_ban_' . $id, $request->request->getString('_token'))) {
            throw new AccessDeniedHttpException('The security token is not valid.');
        }

        try {
            $userId = UserId::fromString($id);
        } catch (InvalidAggregateIdentifier $invalid) {
            throw $this->createNotFoundException($invalid->details(), $invalid);
        }

        $me = $this->getUser();
        if ($me instanceof SecurityUser && $userId->value() === $me->userId()) {
            throw new AccessDeniedHttpException("You can't ban yourself.");
        }

        try {
            ($this->banUser)(new BanUserCommand($userId, $payload->reason));
        } catch (EntityNotFound $notFound) {
            throw $this->createNotFoundException($notFound->details(), $notFound);
        } catch (InvalidBanReason $invalid) {
            return $this->showReasonError($userId, $payload->reason, $invalid);
        }

        $this->addFlash('success', 'The user was banned.');

        return $this->redirectToRoute('admin_user_edit', ['id' => $userId->value()]);
    }

    /**
     * Shows the edit page of the user again, with the reason that was typed and what is wrong with it.
     */
    private function showReasonError(UserId $userId, string $reason, InvalidBanReason $invalid): Response
    {
        $user = ($this->getUser)(new GetUserQuery($userId->value()));

        return $this->render('admin/users/edit.html.twig', [
            'user' => $user,
            'form' => $this->createForm(UserDetailsFormType::class, new UserDetailsData($user->name, $user->email->value())),
            'ban_error' => $invalid->details(),
            'ban_reason' => $reason,
        ], new Response(status: Response::HTTP_UNPROCESSABLE_ENTITY));
    }
}
