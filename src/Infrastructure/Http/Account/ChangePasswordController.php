<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Account;

use App\Application\Identity\ChangePassword\ChangePasswordCommand;
use App\Application\Identity\ChangePassword\ChangePasswordHandler;
use App\Domain\Identity\Exception\InvalidPassword;
use App\Domain\Identity\User\PlainPassword;
use App\Domain\Identity\User\UserId;
use App\Domain\Shared\Exception\EntityNotFound;
use App\Infrastructure\Http\Admin\UserDetailsData;
use App\Infrastructure\Http\Admin\UserDetailsFormType;
use App\Infrastructure\Security\SecurityUser;
use App\Infrastructure\Security\SignedInUserRefresher;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * ChangePasswordController
 *
 * The action of the account page where the signed in user changes their own password.
 *
 * @package App\Infrastructure\Http\Account
 */
final class ChangePasswordController extends AbstractController
{
    public function __construct(
        private readonly ChangePasswordHandler $changePassword,
        private readonly SignedInUserRefresher $refreshSignedInUser,
    ) {
    }

    /**
     * Changes the password of the signed in user.
     *
     * @param SecurityUser $me The signed in user.
     * @param Request $request The current request.
     *
     * @return Response A redirect to the account page, or the page again with the errors.
     */
    #[Route('/account/password', name: 'app_account_password', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function __invoke(#[CurrentUser] SecurityUser $me, Request $request): Response
    {
        $form = $this->createForm(ChangePasswordFormType::class, null, [
            'action' => $this->generateUrl('app_account_password'),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var ChangePasswordData $data */
            $data = $form->getData();

            try {
                // A current password that could not even be a password is simply a wrong one.
                try {
                    $current = PlainPassword::fromString((string) $data->currentPassword);
                } catch (InvalidPassword) {
                    throw InvalidPassword::incorrect();
                }

                ($this->changePassword)(new ChangePasswordCommand(
                    UserId::fromString($me->userId()),
                    $current,
                    PlainPassword::fromString((string) $data->newPassword),
                ));
                ($this->refreshSignedInUser)($me->getUserIdentifier());
            } catch (EntityNotFound $gone) {
                throw $this->createAccessDeniedException($gone->details(), $gone);
            } catch (InvalidPassword $invalid) {
                $field = $invalid->code() === 'incorrect_password' ? $form->get('currentPassword') : $form->get('newPassword');
                $field->addError(new FormError($invalid->details()));
            }

            if ($form->isValid()) {
                $this->addFlash('success', 'Your password was changed.');

                return $this->redirectToRoute('app_account');
            }
        }

        return $this->render('account/index.html.twig', [
            'detailsForm' => $this->createForm(UserDetailsFormType::class, new UserDetailsData($me->name(), $me->getUserIdentifier()), [
                'action' => $this->generateUrl('app_account_details'),
            ]),
            'passwordForm' => $form,
        ], new Response(status: Response::HTTP_UNPROCESSABLE_ENTITY));
    }
}
