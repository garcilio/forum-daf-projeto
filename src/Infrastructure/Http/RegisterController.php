<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http;

use App\ApiAwareException;
use App\Application\Identity\RegisterUser\RegisterUserCommand;
use App\Application\Identity\RegisterUser\RegisterUserHandler;
use App\Domain\Identity\Exception\EmailAlreadyRegistered;
use App\Domain\Identity\Exception\InvalidEmailAddress;
use App\Domain\Identity\Exception\InvalidPassword;
use App\Domain\Identity\Exception\InvalidUserName;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\PlainPassword;
use App\Infrastructure\Http\Registration\RegistrationData;
use App\Infrastructure\Http\Registration\RegistrationFormType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * RegisterController
 *
 * @package App\Infrastructure\Http
 */
final class RegisterController extends AbstractController
{
    /**
     * @param RegisterUserHandler $registerUser The use case that registers the user.
     */
    public function __construct(private readonly RegisterUserHandler $registerUser)
    {
    }

    /**
     * Shows the registration form and registers the user when it is submitted.
     *
     * @param Request $request The current request.
     *
     * @return Response The form, or a redirect to the home page once the user is registered.
     */
    #[Route('/register', name: 'app_register', methods: ['GET', 'POST'])]
    public function __invoke(Request $request): Response
    {
        $form = $this->createForm(RegistrationFormType::class, new RegistrationData());
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var RegistrationData $data */
            $data = $form->getData();

            try {
                ($this->registerUser)(new RegisterUserCommand(
                    (string) $data->name,
                    Email::fromString((string) $data->email),
                    PlainPassword::fromString((string) $data->plainPassword),
                ));
            } catch (ApiAwareException $error) {
                $this->addDomainError($form, $error);
            }

            if ($form->isValid()) {
                $this->addFlash('success', 'Your account was created.');

                return $this->redirectToRoute('app_home');
            }
        }

        return $this->render('registration/register.html.twig', [
            'registrationForm' => $form,
        ], new Response(status: $form->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    /**
     * Shows a domain error next to the field it refers to.
     *
     * @param FormInterface $form The registration form.
     * @param ApiAwareException $error The error raised by the domain or the use case.
     */
    private function addDomainError(FormInterface $form, ApiAwareException $error): void
    {
        $field = match (true) {
            $error instanceof EmailAlreadyRegistered, $error instanceof InvalidEmailAddress => 'email',
            $error instanceof InvalidPassword => 'plainPassword',
            $error instanceof InvalidUserName => 'name',
            default => null,
        };

        ($field === null ? $form : $form->get($field))->addError(new FormError($error->details()));
    }
}
