<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Application\Identity\BanUser;

use App\Application\DomainEventDispatcher;
use App\Application\Identity\BanUser\BanUserCommand;
use App\Application\Identity\BanUser\BanUserHandler;
use App\Application\Identity\UserView;
use App\Application\Transaction;
use App\Domain\Identity\Exception\UserNotFound;
use App\Domain\Identity\User;
use App\Domain\Identity\User\Banishment;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\UserId;
use App\Domain\Identity\UserRepository;
use DateTimeImmutable;
use Mockery;
use RuntimeException;

beforeEach(function () {
    $this->userId = UserId::generate();
    $this->email = Email::fromString('john.doe@example.com');
    $this->command = new BanUserCommand($this->userId, 'Spam');

    $this->user = Mockery::mock(User::class);
    $this->user->shouldReceive('userId')->andReturn($this->userId);
    $this->user->shouldReceive('name')->andReturn('John Doe');
    $this->user->shouldReceive('email')->andReturn($this->email);
    $this->user->shouldReceive('isAdmin')->andReturn(false);
    // The user the handler shows is the one that was banned: the ban itself is the user's, and mocked here.
    $this->user->shouldReceive('isBanned')->andReturn(true);
    $this->occurredOn = new DateTimeImmutable('2026-11-12T13:19:33+00:00');
    $this->user->shouldReceive('banishment')->andReturn(Banishment::withReason('Spamming the forum', $this->occurredOn));

    $this->users = Mockery::mock(UserRepository::class);
    $this->transaction = Mockery::mock(Transaction::class);
    $this->disp = Mockery::mock(DomainEventDispatcher::class);

    $this->handler = new BanUserHandler($this->users, $this->transaction, $this->disp);
});

afterEach(fn () => Mockery::close());

arch('the handler is immutable')
    ->expect(BanUserHandler::class)
    ->toBeFinal()
    ->toBeReadonly();

it('bans the user, with the reason, inside a transaction and dispatches its events', function () {
    $this->users->shouldReceive('withUserId')->once()->with($this->userId)->andReturn($this->user);
    $this->user->shouldReceive('ban')->once()->with('Spam')->andReturnSelf();
    $this->transaction->shouldReceive('run')->once()->andReturnUsing(fn (callable $operation) => $operation());
    $this->disp->shouldReceive('dispatchEventsFrom')->once()->with($this->user);

    ($this->handler)($this->command);
});

it('dispatches the events only after the user is banned', function () {
    $this->users->shouldReceive('withUserId')->once()->andReturn($this->user)->globally()->ordered();
    $this->user->shouldReceive('ban')->once()->andReturnSelf()->globally()->ordered();
    $this->disp->shouldReceive('dispatchEventsFrom')->once()->with($this->user)->globally()->ordered();
    $this->transaction->shouldReceive('run')->once()->andReturnUsing(fn (callable $operation) => $operation());

    ($this->handler)($this->command);
});

it('does not ban the user outside of the transaction', function () {
    $this->users->shouldReceive('withUserId')->once()->andReturn($this->user);
    $this->user->shouldNotReceive('ban');
    $this->transaction->shouldReceive('run')->once()->with(Mockery::type('callable'));
    $this->disp->shouldReceive('dispatchEventsFrom')->once()->with($this->user);

    ($this->handler)($this->command);
});

it('returns the view of the user that was banned', function () {
    $this->users->shouldReceive('withUserId')->once()->andReturn($this->user);
    $this->user->shouldReceive('ban')->once()->andReturnSelf();
    $this->transaction->shouldReceive('run')->once()->andReturnUsing(fn (callable $operation) => $operation());
    $this->disp->shouldReceive('dispatchEventsFrom')->once();

    $view = ($this->handler)($this->command);

    expect($view)->toBeInstanceOf(UserView::class)
        ->and($view->id)->toBe($this->userId)
        ->and($view->name)->toBe('John Doe')
        ->and($view->email)->toBe($this->email)
        ->and($view->admin)->toBeFalse()
        ->and($view->banned)->toBeTrue()
        ->and($view->banReason)->toBe('Spamming the forum')
        ->and($view->bannedAt)->toBe($this->occurredOn);
});

it('does not run anything when the user is not found', function () {
    $this->users->shouldReceive('withUserId')->once()->andThrow(UserNotFound::withIdentifier($this->userId->value()));
    $this->transaction->shouldNotReceive('run');
    $this->disp->shouldNotReceive('dispatchEventsFrom');

    expect(fn () => ($this->handler)($this->command))->toThrow(UserNotFound::class);
});

it('does not dispatch events when the ban fails', function () {
    $this->users->shouldReceive('withUserId')->once()->andReturn($this->user);
    $this->user->shouldReceive('ban')->once()->andThrow(new RuntimeException('invalid'));
    $this->transaction->shouldReceive('run')->once()->andReturnUsing(fn (callable $operation) => $operation());
    $this->disp->shouldNotReceive('dispatchEventsFrom');

    expect(fn () => ($this->handler)($this->command))->toThrow(RuntimeException::class);
});

it('does not dispatch events when the transaction fails', function () {
    $this->users->shouldReceive('withUserId')->once()->andReturn($this->user);
    $this->transaction->shouldReceive('run')->once()->andThrow(new RuntimeException('rolled back'));
    $this->disp->shouldNotReceive('dispatchEventsFrom');

    expect(fn () => ($this->handler)($this->command))->toThrow(RuntimeException::class, 'rolled back');
});
