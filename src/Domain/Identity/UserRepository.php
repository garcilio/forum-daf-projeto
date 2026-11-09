<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Domain\Identity;

use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\UserId;

/**
 * Provides persistence operations for user entities.
 */
interface UserRepository
{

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
