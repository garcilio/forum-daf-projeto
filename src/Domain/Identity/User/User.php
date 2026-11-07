<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Domain\Identity\User;

use App\Domain\Identity\Event\UserRegistered;
use App\Domain\Shared\Event\EventGenerator;
use App\Domain\Shared\Event\EventGeneratorMethods;

/**
 * User
 *
 * @package App\Domain\Identity\User
 */
class User implements EventGenerator
{
    use EventGeneratorMethods;

    /**
     * Creates a user instance.
     *
     * @param UserId $userId The user identifier.
     * @param string $name The user's display name.
     * @param Email $email The user's email address.
     * @param HashedPassword $password The user's hashed password.
     */
    private function __construct(
        private UserId $userId,
        private string $name,
        private Email $email,
        private HashedPassword $password,
    ) {
    }

    /**
     * Registers a new user with the given name, email address, and password.
     *
     * A new user identifier is generated and a registration domain event is recorded.
     *
     * @param string $name The user's display name.
     * @param Email $email The user's email address.
     * @param HashedPassword $password The user's already hashed password.
     *
     * @return User The newly registered user.
     */
    public static function register(string $name, Email $email, HashedPassword $password): User
    {
        $user = new self(UserId::generate(), $name, $email, $password);
        $user->recordThat(new UserRegistered($user->userId, $name, $email));

        return $user;
    }

    /**
     * Returns the user's unique identifier.
     *
     * @return UserId The user identifier.
     */
    public function userId(): UserId
    {
        return $this->userId;
    }

    /**
     * Returns the user's display name.
     *
     * @return string The user's display name.
     */
    public function name(): string
    {
        return $this->name;
    }

    /**
     * Returns the user's email address.
     *
     * @return Email The user's email address.
     */
    public function email(): Email
    {
        return $this->email;
    }

    /**
     * Returns the user's password.
     *
     * @return HashedPassword The user's password.
     */
    public function password(): HashedPassword
    {
        return $this->password;
    }
}
