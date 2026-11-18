<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Security;

use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * BannedUserChecker
 *
 * Refuses the users that are banned, whatever way they authenticate: the sign in form, the
 * remember me cookie or the access token of the API.
 *
 * The check is made after the credentials are right, not before: whoever does not know the
 * password gets the same answer as for a wrong one, so nobody can find out which email
 * addresses belong to banned accounts.
 *
 * @package App\Infrastructure\Security
 */
final readonly class BannedUserChecker implements UserCheckerInterface
{
    /**
     * @inheritDoc
     */
    public function checkPreAuth(UserInterface $user): void
    {
    }

    /**
     * @inheritDoc
     *
     * @throws CustomUserMessageAccountStatusException If the user is banned.
     */
    public function checkPostAuth(UserInterface $user, ?TokenInterface $token = null): void
    {
        if ($user instanceof SecurityUser && $user->isBanned()) {
            throw new CustomUserMessageAccountStatusException('This account was banned.');
        }
    }
}
