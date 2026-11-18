<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Identity\BanUser;

use App\Application\DomainEventDispatcher;
use App\Application\Identity\UserView;
use App\Application\Transaction;
use App\Domain\AppDomainException;
use App\Domain\Identity\UserRepository;
use App\Domain\Shared\Exception\EntityNotFound;

/**
 * BanUserHandler
 *
 * @package App\Application\Identity\BanUser
 */
final readonly class BanUserHandler
{
    public function __construct(
        private UserRepository $users,
        private Transaction $transaction,
        private DomainEventDispatcher $dispatcher
    ) {
    }

    /**
     * Handles a request to ban a user and returns the resulting user view.
     *
     * @param BanUserCommand $command Command containing the target user identifier and ban reason.
     *
     * @return UserView View representation of the banned user.
     * @throws AppDomainException|EntityNotFound If the user with the specified identifier is not found.
     */
    public function __invoke(BanUserCommand $command): UserView
    {
        $user = $this->users->withUserId($command->userId);
        $this->transaction->run(fn() => $user->ban($command->reason));
        $this->dispatcher->dispatchEventsFrom($user);
        return UserView::fromUser($user);
    }
}
