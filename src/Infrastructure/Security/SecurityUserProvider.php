<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Domain\AppDomainException;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\UserRepository;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/**
 * SecurityUserProvider
 *
 * Loads the users that sign in from the domain's UserRepository. A user that is banned is loaded
 * when it signs in, so it can be told why it is refused, but is not refreshed: it is signed out.
 *
 * @implements UserProviderInterface<SecurityUser>
 *
 * @package App\Infrastructure\Security
 */
final readonly class SecurityUserProvider implements UserProviderInterface
{
    /**
     * @param UserRepository $users Finds the registered users.
     */
    public function __construct(private UserRepository $users)
    {
    }

    /**
     * @inheritDoc
     */
    public function loadUserByIdentifier(string $identifier): SecurityUser
    {
        try {
            $user = $this->users->findByEmail(Email::fromString($identifier));
        } catch (AppDomainException) {
            // Not even an email address: treated like any unknown user.
            throw new UserNotFoundException();
        }

        if ($user === null) {
            throw new UserNotFoundException();
        }

        return SecurityUser::fromUser($user);
    }

    /**
     * @inheritDoc
     */
    public function refreshUser(UserInterface $user): SecurityUser
    {
        if (!$user instanceof SecurityUser) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $refreshed = $this->loadUserByIdentifier($user->getUserIdentifier());

        // The session of a user that was banned ends: it is as if the user was not found.
        if ($refreshed->isBanned()) {
            throw new UserNotFoundException();
        }

        return $refreshed;
    }

    /**
     * @inheritDoc
     */
    public function supportsClass(string $class): bool
    {
        return $class === SecurityUser::class || is_subclass_of($class, SecurityUser::class);
    }
}
