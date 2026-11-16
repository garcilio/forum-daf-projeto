<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Application\Identity\UpdateUserDetails;

use App\Application\DomainEventDispatcher;
use App\Application\Identity\UpdateUserDetails\UpdateUserDetailsCommand;
use App\Application\Identity\UpdateUserDetails\UpdateUserDetailsHandler;
use App\Application\Exception\UniqueConstraintViolation;
use App\Application\Transaction;
use App\Domain\Identity\Exception\EmailAlreadyRegistered;
use App\Domain\Identity\Exception\UserNotFound;
use App\Domain\Identity\User;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\UserId;
use App\Domain\Identity\UserRepository;
use Mockery;
use RuntimeException;

beforeEach(function () {
    $this->userId = UserId::generate();
    $this->email = Email::fromString('jane.doe@example.com');
    $this->command = new UpdateUserDetailsCommand($this->userId, $this->email, 'Jane Doe');

    $this->user = Mockery::mock(User::class);
    $this->users = Mockery::mock(UserRepository::class);
    $this->transaction = Mockery::mock(Transaction::class);
    $this->disp = Mockery::mock(DomainEventDispatcher::class);

    $this->handler = new UpdateUserDetailsHandler($this->users, $this->transaction, $this->disp);
});

afterEach(fn () => Mockery::close());

arch('the handler is immutable')
    ->expect(UpdateUserDetailsHandler::class)
    ->toBeFinal()
    ->toBeReadonly();

it('updates the details of the user inside a transaction and dispatches its events', function () {
    $this->users->shouldReceive('withUserId')->once()->with($this->userId)->andReturn($this->user);
    $this->user->shouldReceive('updateDetails')->once()->with('Jane Doe', $this->email)->andReturnSelf();
    $this->transaction->shouldReceive('run')->once()->andReturnUsing(fn (callable $operation) => $operation());
    $this->disp->shouldReceive('dispatchEventsFrom')->once()->with($this->user);

    ($this->handler)($this->command);
});

it('does not touch the user outside of the transaction', function () {
    $this->users->shouldReceive('withUserId')->once()->andReturn($this->user);
    $this->user->shouldNotReceive('updateDetails');
    $this->transaction->shouldReceive('run')->once()->with(Mockery::type('callable'));
    $this->disp->shouldReceive('dispatchEventsFrom')->once()->with($this->user);

    ($this->handler)($this->command);
});

it('does not run anything when the user is not found', function () {
    $this->users->shouldReceive('withUserId')->once()->andThrow(UserNotFound::withIdentifier($this->userId->value()));
    $this->transaction->shouldNotReceive('run');
    $this->disp->shouldNotReceive('dispatchEventsFrom');

    expect(fn () => ($this->handler)($this->command))->toThrow(UserNotFound::class);
});

it('does not dispatch events when the update fails', function () {
    $this->users->shouldReceive('withUserId')->once()->andReturn($this->user);
    $this->user->shouldReceive('updateDetails')->once()->andThrow(new RuntimeException('invalid'));
    $this->transaction->shouldReceive('run')->once()->andReturnUsing(fn (callable $operation) => $operation());
    $this->disp->shouldNotReceive('dispatchEventsFrom');

    expect(fn () => ($this->handler)($this->command))->toThrow(RuntimeException::class);
});

it('does not take the email of another user', function () {
    $this->users->shouldReceive('withUserId')->once()->andReturn($this->user);
    $this->transaction->shouldReceive('run')->once()->andThrow(new UniqueConstraintViolation());
    $this->disp->shouldNotReceive('dispatchEventsFrom');

    expect(fn () => ($this->handler)($this->command))->toThrow(EmailAlreadyRegistered::class);
});
