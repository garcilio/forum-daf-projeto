<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Account;

use App\Infrastructure\Http\Admin\UserDetailsData;
use App\Infrastructure\Http\Admin\UserDetailsFormType;
use App\Infrastructure\Security\SecurityUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * AccountController
 *
 * The page where the signed in user sees and changes their own details and password. Each
 * form posts to its own controller, which shows this page again when something is wrong.
 *
 * @package App\Infrastructure\Http\Account
 */
final class AccountController extends AbstractController
{
    /**
     * Shows the forms of the account.
     *
     * @param SecurityUser $me The signed in user.
     *
     * @return Response The page of the account.
     */
    #[Route('/account', name: 'app_account', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function __invoke(#[CurrentUser] SecurityUser $me): Response
    {
        return $this->render('account/index.html.twig', [
            'detailsForm' => $this->createForm(UserDetailsFormType::class, new UserDetailsData($me->name(), $me->getUserIdentifier()), [
                'action' => $this->generateUrl('app_account_details'),
            ]),
            'passwordForm' => $this->createForm(ChangePasswordFormType::class, null, [
                'action' => $this->generateUrl('app_account_password'),
            ]),
        ]);
    }
}
