<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\OAuth;

use App\Domain\Identity\User\UserId;
use App\Domain\Identity\UserRepository;
use App\Domain\Shared\Exception\InvalidAggregateIdentifier;
use App\Infrastructure\Security\SecurityUser;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/**
 * ApiUserProvider
 *
 * Loads the user an access token was issued to. The token's subject is the domain's
 * UserId, not the email address the web sign in uses.
 *
 * @implements UserProviderInterface<SecurityUser>
 *
 * @package App\Infrastructure\Http\OAuth
 */
final readonly class ApiUserProvider implements UserProviderInterface
{
    /**
     * @param UserRepository $users Finds the registered users.
     */
    public function __construct(private UserRepository $users)
    {
    }

    /**
     * @inheritDoc
     *
     * @param string $identifier The user's id, as a UUID string.
     */
    public function loadUserByIdentifier(string $identifier): SecurityUser
    {
        try {
            $user = $this->users->findById(UserId::fromString($identifier));
        } catch (InvalidAggregateIdentifier) {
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

        $refreshed = $this->loadUserByIdentifier($user->userId());

        // The firewall of the web asks every provider that supports the user to refresh it, not only
        // the one that loaded it: if this one kept a banned user, the session of the web would too.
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
