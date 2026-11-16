<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Application\Identity\ChangePassword;

use App\Application\DomainEventDispatcher;
use App\Application\Identity\ChangePassword\ChangePasswordCommand;
use App\Application\Identity\ChangePassword\ChangePasswordHandler;
use App\Application\Transaction;
use App\Domain\Identity\Exception\InvalidPassword;
use App\Domain\Identity\Exception\UserNotFound;
use App\Domain\Identity\User;
use App\Domain\Identity\User\HashedPassword;
use App\Domain\Identity\User\PasswordHasher;
use App\Domain\Identity\User\PlainPassword;
use App\Domain\Identity\User\UserId;
use App\Domain\Identity\UserRepository;
use Mockery;

beforeEach(function () {
    $this->userId = UserId::generate();
    $this->current = PlainPassword::fromString('current-password');
    $this->new = PlainPassword::fromString('new-password-1');
    $this->stored = HashedPassword::fromHash('stored-hash');
    $this->hashed = HashedPassword::fromHash('new-hash');
    $this->command = new ChangePasswordCommand($this->userId, $this->current, $this->new);

    $this->user = Mockery::mock(User::class);
    $this->users = Mockery::mock(UserRepository::class);
    $this->hasher = Mockery::mock(PasswordHasher::class);
    $this->transaction = Mockery::mock(Transaction::class);
    $this->disp = Mockery::mock(DomainEventDispatcher::class);

    $this->handler = new ChangePasswordHandler($this->users, $this->hasher, $this->transaction, $this->disp);
});

afterEach(fn () => Mockery::close());

arch('the handler is immutable')
    ->expect(ChangePasswordHandler::class)
    ->toBeFinal()
    ->toBeReadonly();

it('hashes the new password and stores it inside a transaction, then dispatches the events', function () {
    $this->users->shouldReceive('withUserId')->once()->with($this->userId)->andReturn($this->user);
    $this->user->shouldReceive('password')->once()->andReturn($this->stored);
    $this->hasher->shouldReceive('verify')->once()->with($this->stored, $this->current)->andReturn(true);
    $this->hasher->shouldReceive('hash')->once()->with($this->new)->andReturn($this->hashed);
    $this->user->shouldReceive('changePassword')->once()->with($this->hashed)->andReturnSelf();
    $this->transaction->shouldReceive('run')->once()->andReturnUsing(fn (callable $operation) => $operation());
    $this->disp->shouldReceive('dispatchEventsFrom')->once()->with($this->user);

    ($this->handler)($this->command);
});

it('changes nothing when the current password is not the one of the user', function () {
    $this->users->shouldReceive('withUserId')->once()->andReturn($this->user);
    $this->user->shouldReceive('password')->once()->andReturn($this->stored);
    $this->hasher->shouldReceive('verify')->once()->with($this->stored, $this->current)->andReturn(false);
    $this->hasher->shouldNotReceive('hash');
    $this->user->shouldNotReceive('changePassword');
    $this->transaction->shouldNotReceive('run');
    $this->disp->shouldNotReceive('dispatchEventsFrom');

    expect(fn () => ($this->handler)($this->command))->toThrow(InvalidPassword::class, 'Password is incorrect');
});

it('does not run anything when the user is not found', function () {
    $this->users->shouldReceive('withUserId')->once()->andThrow(UserNotFound::withIdentifier($this->userId->value()));
    $this->hasher->shouldNotReceive('verify');
    $this->transaction->shouldNotReceive('run');
    $this->disp->shouldNotReceive('dispatchEventsFrom');

    expect(fn () => ($this->handler)($this->command))->toThrow(UserNotFound::class);
});
