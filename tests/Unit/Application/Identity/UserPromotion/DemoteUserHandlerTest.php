<?php
/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Tests\Unit\Application\Identity\UserPromotion;

use App\Application\DomainEventDispatcher;
use App\Application\Identity\UserPromotion\DemoteUserCommand;
use App\Application\Identity\UserPromotion\DemoteUserHandler;
use App\Application\Transaction;
use App\Domain\Identity\User;
use App\Domain\Identity\UserRepository;
use Mockery;

beforeEach(function () {
    $this->userId = User\UserId::generate();
    $this->user = Mockery::mock(User::class);
    $this->user->shouldReceive('demote')->andReturnSelf();
    $this->users = Mockery::mock(UserRepository::class);
    $this->users->shouldReceive('withUserId')->with($this->userId)->andReturn($this->user);

    $this->transaction = Mockery::mock(Transaction::class);
    $this->transaction->shouldReceive('run')->andReturnUsing(fn (callable $operation) => $operation());

    $this->disp = Mockery::mock(DomainEventDispatcher::class);
    $this->disp->shouldReceive('dispatchEventsFrom')->with($this->user);

    $this->commandHandler = new DemoteUserHandler($this->users, $this->transaction, $this->disp);
});

it('retrieves and demotes a user', function () {
    $command = new DemoteUserCommand($this->userId);

    $this->commandHandler->__invoke($command);
    $this->user->shouldHaveReceived('demote')->once();
});

it('runs the changes inside a transaction', function () {
    $command = new DemoteUserCommand($this->userId);

    $this->commandHandler->__invoke($command);
    $this->transaction->shouldHaveReceived('run')->once();
});

it('dispatches events recorded on user demotion', function () {
    $command = new DemoteUserCommand($this->userId);

    $this->commandHandler->__invoke($command);
    $this->disp->shouldHaveReceived('dispatchEventsFrom')->once();
});
