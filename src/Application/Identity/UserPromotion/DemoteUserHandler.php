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
use App\Domain\Identity\UserRepository;

/**
 * DemoteUserHandler
 *
 * @package App\Application\Identity\UserPromotion
 */
readonly class DemoteUserHandler
{
    public function __construct(
        private UserRepository $users,
        private Transaction $transaction,
        private DomainEventDispatcher $dispatcher,
    ) {
    }

    public function __invoke(DemoteUserCommand $command): void
    {
        $user = $this->users->withUserId($command->userId);
        $this->transaction->run(fn () => $user->demote());
        $this->dispatcher->dispatchEventsFrom($user);
    }
}
