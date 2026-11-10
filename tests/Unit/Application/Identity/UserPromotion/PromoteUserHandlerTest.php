<?php
/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Tests\Unit\Application\Identity\UserPromotion;

use App\Application\DomainEventDispatcher;
use App\Application\Identity\UserPromotion\PromoteUserCommand;
use App\Application\Identity\UserPromotion\PromoteUserHandler;
use App\Application\Transaction;
use App\Domain\Identity\User;
use App\Domain\Identity\User\UserId;
use App\Domain\Identity\UserRepository;

it('retrieves user and promotes him', function () {
    $userId = UserId::generate();
    $user = \Mockery::mock(User::class);
    $user->shouldReceive('userId')->andReturn($userId);

    $users = \Mockery::mock(UserRepository::class);
    $users->shouldReceive('withUserId')->once()->with($userId)->andReturn($user);

    $transaction = \Mockery::mock(Transaction::class);
    $transaction->shouldReceive('run')->once()->andReturnUsing(fn (callable $operation) => $operation());

    $dispatcher = \Mockery::mock(DomainEventDispatcher::class);
    $dispatcher->shouldReceive('dispatchEventsFrom')->once()->with($user);

    $command = new PromoteUserCommand($userId);

    $user->shouldReceive('promote')->once();

    $handler = new PromoteUserHandler($users, $transaction, $dispatcher);
    $handler($command);
});
