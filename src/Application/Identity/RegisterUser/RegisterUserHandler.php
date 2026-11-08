<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Identity\RegisterUser;

use App\Application\DomainEventDispatcher;
use App\Application\Exception\UniqueConstraintViolation;
use App\Application\Identity\UserView;
use App\Application\Transaction;
use App\Domain\Identity\Exception\EmailAlreadyRegistered;
use App\Domain\Identity\Exception\InvalidUserName;
use App\Domain\Identity\User;
use App\Domain\Identity\User\PasswordHasher;
use App\Domain\Identity\UserRepository;

/**
 * RegisterUserHandler
 *
 * Deliberately neither `final` nor `readonly`: Mockery cannot replace the methods of such
 * classes, and the console command that calls this handler is unit tested with it mocked.
 * The dependencies are still immutable (`private readonly`).
 *
 * @package App\Application\Identity\RegisterUser
 */
class RegisterUserHandler
{
    /**
     * @param UserRepository $userRepository Stores and finds users.
     * @param Transaction $transaction Persists the new user atomically.
     * @param PasswordHasher $passwordHasher Hashes the plain password.
     * @param DomainEventDispatcher $dispatcher Dispatches the events recorded by the user.
     */
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly Transaction $transaction,
        private readonly PasswordHasher $passwordHasher,
        private readonly DomainEventDispatcher $dispatcher
    ) {
    }

    /**
     * Registers a new user from the supplied command.
     *
     * Checks that the email is free, hashes the plain password, creates the user, persists
     * it within a transaction and, only once that has succeeded, dispatches the domain
     * events the user recorded.
     *
     * @param RegisterUserCommand $command Command containing the registration data.
     *
     * @return UserView The view of the newly registered user.
     *
     * @throws EmailAlreadyRegistered If another user already has the email address.
     * @throws InvalidUserName If the name is blank or too long.
     */
    public function __invoke(RegisterUserCommand $command): UserView
    {
        if ($this->userRepository->findByEmail($command->email) !== null) {
            throw EmailAlreadyRegistered::forAddress($command->email->value());
        }

        $user = User::register(
            $command->name,
            $command->email,
            $this->passwordHasher->hash($command->password),
        );

        try {
            $this->transaction->run(function () use ($user): void {
                $this->userRepository->add($user);
            });
        } catch (UniqueConstraintViolation $violation) {
            // Another request registered the same email after the check above.
            throw EmailAlreadyRegistered::forAddress($command->email->value(), previous: $violation);
        }

        $this->dispatcher->dispatch(...$user->releaseEvents());

        return UserView::fromUser($user);
    }
}
