<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Account;

use App\ApiAwareException;
use App\Application\Identity\UpdateUserDetails\UpdateUserDetailsCommand;
use App\Application\Identity\UpdateUserDetails\UpdateUserDetailsHandler;
use App\Domain\Identity\Exception\EmailAlreadyRegistered;
use App\Domain\Identity\Exception\InvalidEmailAddress;
use App\Domain\Identity\Exception\InvalidUserName;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\UserId;
use App\Domain\Shared\Exception\EntityNotFound;
use App\Infrastructure\Http\Admin\UserDetailsData;
use App\Infrastructure\Http\Admin\UserDetailsFormType;
use App\Infrastructure\Security\SecurityUser;
use App\Infrastructure\Security\SignedInUserRefresher;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * UpdateDetailsController
 *
 * The action of the account page where the signed in user changes their own name and email.
 *
 * @package App\Infrastructure\Http\Account
 */
final class UpdateDetailsController extends AbstractController
{
    public function __construct(
        private readonly UpdateUserDetailsHandler $updateUserDetails,
        private readonly SignedInUserRefresher $refreshSignedInUser,
    ) {
    }

    /**
     * Updates the details of the signed in user.
     *
     * @param SecurityUser $me The signed in user.
     * @param Request $request The current request.
     *
     * @return Response A redirect to the account page, or the page again with the errors.
     */
    #[Route('/account/details', name: 'app_account_details', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function __invoke(#[CurrentUser] SecurityUser $me, Request $request): Response
    {
        $form = $this->createForm(UserDetailsFormType::class, new UserDetailsData($me->name(), $me->getUserIdentifier()), [
            'action' => $this->generateUrl('app_account_details'),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UserDetailsData $data */
            $data = $form->getData();

            try {
                $email = Email::fromString((string) $data->email);
                ($this->updateUserDetails)(new UpdateUserDetailsCommand(
                    UserId::fromString($me->userId()),
                    $email,
                    (string) $data->name,
                ));
                ($this->refreshSignedInUser)($email->value());
            } catch (EntityNotFound $gone) {
                throw $this->createAccessDeniedException($gone->details(), $gone);
            } catch (ApiAwareException $error) {
                $this->addDomainError($form, $error);
            }

            if ($form->isValid()) {
                $this->addFlash('success', 'Your details were updated.');

                return $this->redirectToRoute('app_account');
            }
        }

        return $this->render('account/index.html.twig', [
            'detailsForm' => $form,
            'passwordForm' => $this->createForm(ChangePasswordFormType::class, null, [
                'action' => $this->generateUrl('app_account_password'),
            ]),
        ], new Response(status: Response::HTTP_UNPROCESSABLE_ENTITY));
    }

    /**
     * Shows a domain error next to the field it refers to.
     */
    private function addDomainError(FormInterface $form, ApiAwareException $error): void
    {
        $field = match (true) {
            $error instanceof EmailAlreadyRegistered, $error instanceof InvalidEmailAddress => 'email',
            $error instanceof InvalidUserName => 'name',
            default => null,
        };

        ($field === null ? $form : $form->get($field))->addError(new FormError($error->details()));
    }
}
