<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Admin;

use App\ApiAwareException;
use App\Application\Identity\GetUser\GetUser;
use App\Application\Identity\GetUser\GetUserQuery;
use App\Application\Identity\UpdateUserDetails\UpdateUserDetailsCommand;
use App\Application\Identity\UpdateUserDetails\UpdateUserDetailsHandler;
use App\Domain\Identity\Exception\EmailAlreadyRegistered;
use App\Domain\Identity\Exception\InvalidEmailAddress;
use App\Domain\Identity\Exception\InvalidUserName;
use App\Domain\Identity\Exception\UserNotFound;
use App\Domain\Identity\User\Email;
use App\Domain\Shared\Exception\EntityNotFound;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * UserEditController
 *
 * The page of the administration where an admin edits the details of a user. Opened from
 * the users list.
 *
 * @package App\Infrastructure\Http\Admin
 */
final class UserEditController extends AbstractController
{
    public function __construct(
        private readonly GetUser $getUser,
        private readonly UpdateUserDetailsHandler $updateUserDetails,
    ) {
    }

    /**
     * Shows the form with the details of the user and updates them when it is submitted.
     *
     * @param string $id The identifier of the user to edit.
     * @param Request $request The current request.
     *
     * @return Response The form, or a redirect to the users list once the details are updated.
     */
    #[Route('/admin/users/{id}/edit', name: 'admin_user_edit', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function __invoke(string $id, Request $request): Response
    {
        try {
            $user = ($this->getUser)(new GetUserQuery($id));
        } catch (UserNotFound $notFound) {
            throw $this->createNotFoundException($notFound->details(), $notFound);
        }

        $form = $this->createForm(UserDetailsFormType::class, new UserDetailsData($user->name, $user->email->value()));
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UserDetailsData $data */
            $data = $form->getData();

            try {
                ($this->updateUserDetails)(new UpdateUserDetailsCommand(
                    $user->id,
                    Email::fromString((string) $data->email),
                    (string) $data->name,
                ));
            } catch (UserNotFound|EntityNotFound $notFound) {
                throw $this->createNotFoundException($notFound->details(), $notFound);
            } catch (ApiAwareException $error) {
                $this->addDomainError($form, $error);
            }

            if ($form->isValid()) {
                $this->addFlash('success', 'The details of the user were updated.');

                return $this->redirectToRoute('admin_user_index');
            }
        }

        return $this->render('admin/users/edit.html.twig', [
            'user' => $user,
            'form' => $form,
        ], new Response(status: $form->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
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
