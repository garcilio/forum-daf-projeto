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
use App\Infrastructure\Security\SecurityUser;
use Mockery;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

arch('it is immutable')
    ->expect(SecurityUser::class)
    ->toBeFinal()
    ->toBeReadonly();

beforeEach(function () {
    $this->user = new SecurityUser('0192f0c0-0000-7000-8000-000000000000', 'John Doe', 'john.doe@example.com', '$2y$04$hash');
});

it('is a security user with a password', function () {
    expect($this->user)->toBeInstanceOf(UserInterface::class)
        ->toBeInstanceOf(PasswordAuthenticatedUserInterface::class);
});

it('is identified by its email address', function () {
    expect($this->user->getUserIdentifier())->toBe('john.doe@example.com')
        ->and($this->user->userId())->toBe('0192f0c0-0000-7000-8000-000000000000')
        ->and($this->user->name())->toBe('John Doe')
        ->and($this->user->getPassword())->toBe('$2y$04$hash');
});

it('always has the user role', function () {
    expect($this->user->getRoles())->toBe(['ROLE_USER'])
        ->and((new SecurityUser('id', 'A', 'a@b.pt', 'hash', ['ROLE_ADMIN']))->getRoles())->toBe(['ROLE_ADMIN', 'ROLE_USER']);
});

it('keeps the password hash out of the serialized form', function () {
    $serialized = serialize($this->user);

    expect($serialized)->not->toContain('$2y$04$hash')
        ->and($serialized)->toContain(hash('crc32c', '$2y$04$hash'));
});

/**
 * A mock of a domain user.
 */
function domainUser(UserId $userId, bool $admin, bool $banned = false): User
{
    $user = Mockery::mock(User::class);
    $user->shouldReceive('userId')->andReturn($userId);
    $user->shouldReceive('name')->andReturn('John Doe');
    $user->shouldReceive('email')->andReturn(Email::fromString('john.doe@example.com'));
    $user->shouldReceive('password')->andReturn(HashedPassword::fromHash('$2y$04$hash'));
    $user->shouldReceive('isAdmin')->andReturn($admin);
    $user->shouldReceive('isBanned')->andReturn($banned);

    return $user;
}

it('is created from a domain user', function () {
    $userId = UserId::generate();

    $securityUser = SecurityUser::fromUser(domainUser($userId, admin: false));

    expect($securityUser->userId())->toBe($userId->value())
        ->and($securityUser->name())->toBe('John Doe')
        ->and($securityUser->getUserIdentifier())->toBe('john.doe@example.com')
        ->and($securityUser->getPassword())->toBe('$2y$04$hash')
        ->and($securityUser->getRoles())->toBe(['ROLE_USER']);
});

it('is an admin when the domain user is an admin', function () {
    $securityUser = SecurityUser::fromUser(domainUser(UserId::generate(), admin: true));

    expect($securityUser->getRoles())->toBe(['ROLE_ADMIN', 'ROLE_USER']);
});

it('is not an admin when the domain user is not an admin', function () {
    $securityUser = SecurityUser::fromUser(domainUser(UserId::generate(), admin: false));

    expect($securityUser->getRoles())->not->toContain('ROLE_ADMIN');
});

it('is not banned unless it is told so', function () {
    expect($this->user->isBanned())->toBeFalse()
        ->and((new SecurityUser('id', 'A', 'a@b.pt', 'hash', banned: true))->isBanned())->toBeTrue();
});

it('is banned when the domain user is banned', function () {
    expect(SecurityUser::fromUser(domainUser(UserId::generate(), admin: false, banned: true))->isBanned())->toBeTrue()
        ->and(SecurityUser::fromUser(domainUser(UserId::generate(), admin: false, banned: false))->isBanned())->toBeFalse();
});

it('is still banned after the session stores it', function () {
    $banned = new SecurityUser('id', 'A', 'a@b.pt', 'hash', banned: true);

    expect(unserialize(serialize($banned))->isBanned())->toBeTrue();
});
