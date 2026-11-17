<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Application\Identity\GetUser;

use App\Application\Identity\GetUser\GetUser;
use App\Application\Identity\GetUser\GetUserQuery;
use App\Application\Identity\UserView;
use App\Domain\Identity\Exception\UserNotFound;
use App\Domain\Identity\User;
use App\Domain\Identity\User\Banishment;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\UserId;
use App\Domain\Identity\UserRepository;
use Mockery;

arch('the use case is immutable')
    ->expect(GetUser::class)
    ->toBeFinal()
    ->toBeReadonly();

beforeEach(function () {
    $this->users = Mockery::mock(UserRepository::class);
    $this->getUser = new GetUser($this->users);

    $this->userId = UserId::generate();
    $this->user = Mockery::mock(User::class);
    $this->user->shouldReceive('userId')->andReturn($this->userId);
    $this->user->shouldReceive('name')->andReturn('John Doe');
    $this->user->shouldReceive('email')->andReturn(Email::fromString('john.doe@example.com'));
    $this->user->shouldReceive('isAdmin')->andReturn(false);
    $this->banned = false;
    $this->user->shouldReceive('isBanned')->andReturnUsing(fn () => $this->banned);
    $this->user->shouldReceive('banishment')->andReturnUsing(
        fn () => $this->banned ? Banishment::withReason('Spamming the forum') : null,
    );
});

afterEach(fn () => Mockery::close());

it('shows the user', function () {
    $this->users->shouldReceive('findById')->once()
        ->with(Mockery::on(fn (UserId $id) => $id->equalsTo($this->userId)))
        ->andReturn($this->user);

    $view = ($this->getUser)(new GetUserQuery($this->userId->value()));

    expect($view)->toBeInstanceOf(UserView::class)
        ->and($view->id)->toBe($this->userId)
        ->and($view->name)->toBe('John Doe')
        ->and((string) $view->email)->toBe('john.doe@example.com');
});

it('shows whether the user is banned', function (bool $banned) {
    $this->banned = $banned;
    $this->users->shouldReceive('findById')->once()->andReturn($this->user);

    $view = ($this->getUser)(new GetUserQuery($this->userId->value()));

    expect($view->banned)->toBe($banned)
        ->and($view->banReason)->toBe($banned ? 'Spamming the forum' : null);
})->with([
    'banned' => [true],
    'not banned' => [false],
]);

it('does not show a user that is not registered', function () {
    $this->users->shouldReceive('findById')->once()->andReturnNull();

    expect(fn () => ($this->getUser)(new GetUserQuery($this->userId->value())))
        ->toThrow(UserNotFound::class);
});

it('does not show an identifier that is not a user id', function () {
    $this->users->shouldNotReceive('findById');

    expect(fn () => ($this->getUser)(new GetUserQuery('not-a-user-id')))
        ->toThrow(UserNotFound::class);
});
