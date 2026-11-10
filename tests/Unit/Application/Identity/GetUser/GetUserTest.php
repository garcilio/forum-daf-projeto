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
use App\Application\Identity\UserResource;
use App\Application\Identity\UserWithEmailResource;
use App\Domain\Identity\Exception\UserNotFound;
use App\Domain\Identity\User;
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
});

afterEach(fn () => Mockery::close());

it('shows the user without the email address by default', function () {
    $this->users->shouldReceive('findById')->once()
        ->with(Mockery::on(fn (UserId $id) => $id->equalsTo($this->userId)))
        ->andReturn($this->user);

    $resource = ($this->getUser)(new GetUserQuery($this->userId->value()));

    expect($resource)->toBeInstanceOf(UserResource::class);
});

it('shows the email address to a caller that may see it', function () {
    $this->users->shouldReceive('findById')->once()->andReturn($this->user);

    $resource = ($this->getUser)(new GetUserQuery($this->userId->value(), withEmail: true));

    expect($resource)->toBeInstanceOf(UserWithEmailResource::class);
});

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
