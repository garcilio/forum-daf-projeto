<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Identity\ChangePassword;

use App\Application\DomainEventDispatcher;
use App\Application\Transaction;
use App\Domain\AppDomainException;
use App\Domain\Identity\Exception\InvalidPassword;
use App\Domain\Identity\User\PasswordHasher;
use App\Domain\Identity\UserRepository;
use App\Domain\Shared\Exception\EntityNotFound;

/**
 * ChangePasswordHandler
 *
 * @package App\Application\Identity\ChangePassword
 */
final readonly class ChangePasswordHandler
{
    public function __construct(
        private UserRepository $users,
        private PasswordHasher $passwordHasher,
        private Transaction $transaction,
        private DomainEventDispatcher $dispatcher,
    ) {
    }

    /**
     * Replaces the password of a user, once the user proves to know the current one.
     *
     * @throws EntityNotFound If there is no user with that identifier.
     * @throws InvalidPassword|AppDomainException If the current password is not the user's password.
     */
    public function __invoke(ChangePasswordCommand $command): void
    {
        $user = $this->users->withUserId($command->userId);

        if (!$this->passwordHasher->verify($user->password(), $command->currentPassword)) {
            throw InvalidPassword::incorrect();
        }

        $password = $this->passwordHasher->hash($command->newPassword);
        $this->transaction->run(fn () => $user->changePassword($password));
        $this->dispatcher->dispatchEventsFrom($user);
    }
}
