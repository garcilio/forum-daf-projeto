<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Identity\UpdateUserDetails;

use App\Application\DomainEventDispatcher;
use App\Application\Exception\UniqueConstraintViolation;
use App\Application\Transaction;
use App\Domain\Identity\Exception\EmailAlreadyRegistered;
use App\Domain\Identity\UserRepository;

/**
 * UpdateUserDetailsHandler
 *
 * @package App\Application\Identity\UpdateUserDetails
 */
final readonly class UpdateUserDetailsHandler
{

    public function __construct(
        private UserRepository $userRepository,
        private Transaction $transaction,
        private DomainEventDispatcher $dispatcher
    ) {
    }

    /**
     * Updates the name and the email of a user.
     *
     * @throws EmailAlreadyRegistered If another user already has the email address.
     */
    public function __invoke(UpdateUserDetailsCommand $command): void
    {
        $user = $this->userRepository->withUserId($command->userId);
        $operation = fn () => $user->updateDetails($command->name, $command->email);

        try {
            $this->transaction->run($operation);
        } catch (UniqueConstraintViolation $violation) {
            throw EmailAlreadyRegistered::forAddress($command->email->value(), previous: $violation);
        }

        $this->dispatcher->dispatchEventsFrom($user);
    }
}
