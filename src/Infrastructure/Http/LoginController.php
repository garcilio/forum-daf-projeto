<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

/**
 * LoginController
 *
 * Shows the sign in form. The form is submitted to the same route, where the firewall's
 * form_login authenticator handles it before the controller runs.
 *
 * @package App\Infrastructure\Http
 */
final class LoginController extends AbstractController
{
    /**
     * Shows the sign in form, with the error of the last attempt if there was one.
     *
     * @param AuthenticationUtils $authenticationUtils Gives the last error and the last username.
     *
     * @return Response The rendered sign in page.
     */
    #[Route('/login', name: 'app_login', methods: ['GET', 'POST'])]
    public function __invoke(AuthenticationUtils $authenticationUtils): Response
    {
        return $this->render('security/login.html.twig', [
            'error' => $authenticationUtils->getLastAuthenticationError(),
            'last_username' => $authenticationUtils->getLastUsername(),
        ]);
    }
}
