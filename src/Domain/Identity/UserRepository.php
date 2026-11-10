<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Domain\Identity;

use App\Domain\AppDomainException;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\UserId;
use App\Domain\Shared\Exception\EntityNotFound;

/**
 * Provides persistence operations for user entities.
 */
interface UserRepository
{

    /**
     * Finds the user with the given identifier.
     *
     * @param UserId $userId The identifier to look for.
     *
     * @return User The user stored in the repository under the given identifier.
     * @throws AppDomainException|EntityNotFound When no user is found under the given identifier.
     */
    public function withUserId(UserId $userId): User;

    /**
     * Adds a new user to the repository.
     *
     * @param User $user
     * @return User
     */
    public function add(User $user): User;

    /**
     * Finds the user registered with the given email address.
     *
     * @param Email $email The email address to look for.
     *
     * @return User|null The user, or null when no user is registered with that address.
     */
    public function findByEmail(Email $email): ?User;

    /**
     * Finds the user with the given identifier.
     *
     * @param UserId $userId The identifier to look for.
     *
     * @return User|null The user, or null when there is no user with that identifier.
     */
    public function findById(UserId $userId): ?User;
}
