<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Http\OAuth;

use App\Domain\Identity\User;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\HashedPassword;
use App\Domain\Identity\User\UserId;
use App\Domain\Identity\UserRepository;
use App\Infrastructure\Http\OAuth\ApiUserProvider;
use App\Infrastructure\Security\SecurityUser;
use Mockery;
use RuntimeException;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\InMemoryUser;
use Symfony\Component\Security\Core\User\UserProviderInterface;

arch('it is immutable')
    ->expect(ApiUserProvider::class)
    ->toBeFinal()
    ->toBeReadonly();

beforeEach(function () {
    $this->users = Mockery::mock(UserRepository::class);
    $this->provider = new ApiUserProvider($this->users);

    $this->userId = UserId::generate();
    $this->user = Mockery::mock(User::class);
    $this->user->shouldReceive('userId')->andReturn($this->userId);
    $this->user->shouldReceive('name')->andReturn('John Doe');
    $this->user->shouldReceive('email')->andReturn(Email::fromString('john.doe@example.com'));
    $this->user->shouldReceive('password')->andReturn(HashedPassword::fromHash('$2y$04$hash'));
    $this->user->shouldReceive('isAdmin')->andReturn(false);
    $this->banned = false;
    $this->user->shouldReceive('isBanned')->andReturnUsing(fn () => $this->banned);
});

afterEach(fn () => Mockery::close());

it('is a user provider', function () {
    expect($this->provider)->toBeInstanceOf(UserProviderInterface::class);
});

it('loads the user a token was issued to by its id', function () {
    $this->users->shouldReceive('findById')->once()
        ->with(Mockery::on(fn (UserId $id) => $id->equalsTo($this->userId)))
        ->andReturn($this->user);

    $user = $this->provider->loadUserByIdentifier($this->userId->value());

    expect($user)->toBeInstanceOf(SecurityUser::class)
        ->and($user->userId())->toBe($this->userId->value())
        ->and($user->name())->toBe('John Doe');
});

it('does not find a user that is not registered', function () {
    $this->users->shouldReceive('findById')->once()->andReturnNull();

    expect(fn () => $this->provider->loadUserByIdentifier($this->userId->value()))
        ->toThrow(UserNotFoundException::class);
});

it('does not look for an identifier that is not a user id', function () {
    $this->users->shouldNotReceive('findById');

    expect(fn () => $this->provider->loadUserByIdentifier('john.doe@example.com'))
        ->toThrow(UserNotFoundException::class);
});

it('does not hide persistence failures', function () {
    $failure = new RuntimeException('database down');
    $this->users->shouldReceive('findById')->once()->andThrow($failure);

    expect(fn () => $this->provider->loadUserByIdentifier($this->userId->value()))->toThrow($failure);
});

it('refreshes a user by its id', function () {
    $this->users->shouldReceive('findById')->once()->andReturn($this->user);
    $current = SecurityUser::fromUser($this->user);

    expect($this->provider->refreshUser($current)->userId())->toBe($this->userId->value());
});

it('loads a banned user too, so the firewall of the API can refuse its token', function () {
    $this->banned = true;
    $this->users->shouldReceive('findById')->once()->andReturn($this->user);

    expect($this->provider->loadUserByIdentifier($this->userId->value())->isBanned())->toBeTrue();
});

it('does not refresh a banned user: the session of the web, which tries every provider, must end', function () {
    $this->banned = true;
    $this->users->shouldReceive('findById')->once()->andReturn($this->user);
    $current = new SecurityUser($this->userId->value(), 'John Doe', 'john.doe@example.com', '$2y$04$hash');

    expect(fn () => $this->provider->refreshUser($current))->toThrow(UserNotFoundException::class);
});

it('does not refresh users it did not load', function () {
    expect(fn () => $this->provider->refreshUser(new InMemoryUser('john', null)))
        ->toThrow(UnsupportedUserException::class);
});

it('supports the security user', function () {
    expect($this->provider->supportsClass(SecurityUser::class))->toBeTrue()
        ->and($this->provider->supportsClass(InMemoryUser::class))->toBeFalse();
});
