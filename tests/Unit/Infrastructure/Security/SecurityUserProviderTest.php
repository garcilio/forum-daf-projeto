<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Security;

use App\Domain\Identity\User;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\HashedPassword;
use App\Domain\Identity\User\UserId;
use App\Domain\Identity\UserRepository;
use App\Infrastructure\Security\SecurityUser;
use App\Infrastructure\Security\SecurityUserProvider;
use Mockery;
use RuntimeException;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

arch('it is immutable')
    ->expect(SecurityUserProvider::class)
    ->toBeFinal()
    ->toBeReadonly();

beforeEach(function () {
    $this->users = Mockery::mock(UserRepository::class);
    $this->provider = new SecurityUserProvider($this->users);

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

it('loads a user by its email address', function () {
    $this->users->shouldReceive('findByEmail')->once()
        ->with(Mockery::on(fn (Email $email) => $email->value() === 'john.doe@example.com'))
        ->andReturn($this->user);

    $user = $this->provider->loadUserByIdentifier('John.Doe@Example.com');

    expect($user)->toBeInstanceOf(SecurityUser::class)
        ->and($user->getUserIdentifier())->toBe('john.doe@example.com')
        ->and($user->userId())->toBe($this->userId->value())
        ->and($user->name())->toBe('John Doe')
        ->and($user->getPassword())->toBe('$2y$04$hash');
});

it('does not find a user that is not registered', function () {
    $this->users->shouldReceive('findByEmail')->once()->andReturnNull();

    expect(fn () => $this->provider->loadUserByIdentifier('nobody@example.com'))
        ->toThrow(UserNotFoundException::class);
});

it('does not look for an identifier that is not an email address', function () {
    $this->users->shouldNotReceive('findByEmail');

    expect(fn () => $this->provider->loadUserByIdentifier('not-an-email'))
        ->toThrow(UserNotFoundException::class);
});

it('does not hide persistence failures', function () {
    $failure = new RuntimeException('database down');
    $this->users->shouldReceive('findByEmail')->once()->andThrow($failure);

    expect(fn () => $this->provider->loadUserByIdentifier('john.doe@example.com'))->toThrow($failure);
});

it('refreshes a user by loading it again', function () {
    $this->users->shouldReceive('findByEmail')->once()->andReturn($this->user);

    $refreshed = $this->provider->refreshUser(new SecurityUser('id', 'John Doe', 'john.doe@example.com', 'old-hash'));

    expect($refreshed->getPassword())->toBe('$2y$04$hash');
});

it('loads a banned user too, so that the sign in can tell why it is refused', function () {
    $this->banned = true;
    $this->users->shouldReceive('findByEmail')->once()->andReturn($this->user);

    expect($this->provider->loadUserByIdentifier('john.doe@example.com')->isBanned())->toBeTrue();
});

it('does not refresh a banned user, so the session of a user that was banned ends', function () {
    $this->banned = true;
    $this->users->shouldReceive('findByEmail')->once()->andReturn($this->user);

    expect(fn () => $this->provider->refreshUser(
        new SecurityUser('id', 'John Doe', 'john.doe@example.com', 'old-hash'),
    ))->toThrow(UserNotFoundException::class);
});

it('refuses to refresh a user of another type', function () {
    $other = Mockery::mock(UserInterface::class);

    expect(fn () => $this->provider->refreshUser($other))->toThrow(UnsupportedUserException::class);
});

it('supports only its own user class', function () {
    expect($this->provider->supportsClass(SecurityUser::class))->toBeTrue()
        ->and($this->provider->supportsClass(UserInterface::class))->toBeFalse();
});
