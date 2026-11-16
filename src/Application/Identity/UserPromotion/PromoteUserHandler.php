<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Identity\UserPromotion;

use App\Application\DomainEventDispatcher;
use App\Application\Transaction;
use App\Domain\AppDomainException;
use App\Domain\Identity\UserRepository;
use App\Domain\Shared\Exception\EntityNotFound;

/**
 * PromoteUserHandler
 *
 * @package App\Application\Identity\UserPromotion
 */
readonly class PromoteUserHandler
{
    public function __construct(
        private UserRepository        $users,
        private Transaction           $transaction,
        private DomainEventDispatcher $dispatcher
    ) {
    }

    /**
     * @throws AppDomainException|EntityNotFound
     */
    public function __invoke(PromoteUserCommand $command): void
    {
        $user = $this->users->withUserId($command->userId);
        $this->transaction->run(fn() => $user->promote());
        $this->dispatcher->dispatchEventsFrom($user);
    }
}
