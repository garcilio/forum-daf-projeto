<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Security;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/**
 * SignedInUserRefresher
 *
 * Keeps the session of a user that changes the email or the password. The session stores
 * the identifier (the email) and a checksum of the password, so after either changes the
 * next request would not find the user, or would find it different, and sign it out.
 *
 * @package App\Infrastructure\Security
 */
final readonly class SignedInUserRefresher
{
    /** The firewall that signs in the users. */
    private const string FIREWALL = 'main';

    /**
     * @param UserProviderInterface<SecurityUser> $users Loads the user as it is stored now.
     * @param TokenStorageInterface $tokens Holds the token of the current session.
     */
    public function __construct(
        #[Autowire(service: SecurityUserProvider::class)] private UserProviderInterface $users,
        private TokenStorageInterface $tokens,
    ) {
    }

    /**
     * Signs the user in again with what is stored now.
     *
     * @param string $email The email address of the user, which may just have changed.
     */
    public function __invoke(string $email): void
    {
        $user = $this->users->loadUserByIdentifier($email);

        $this->tokens->setToken(new UsernamePasswordToken($user, self::FIREWALL, $user->getRoles()));
    }
}
