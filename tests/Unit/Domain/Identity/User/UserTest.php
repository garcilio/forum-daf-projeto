<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Identity\User;

use App\Domain\Identity\Event\UserDemoted;
use App\Domain\Identity\Event\UserPromoted;
use App\Domain\Identity\Event\UserRegistered;
use App\Domain\Identity\Exception\InvalidUserName;
use App\Domain\Identity\User;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\HashedPassword;
use App\Domain\Identity\User\UserId;
use App\Domain\Shared\Event\EventGenerator;

function registeredUser(): User
{
    return User::register(
        'John Doe',
        Email::fromString('john.doe@example.com'),
        HashedPassword::fromHash('hashed-password'),
    );
}

it('can be created through a register factory', function () {
    $name = 'John Doe';
    $email = Email::fromString('john.doe@example.com');
    $password = HashedPassword::fromHash('hashed-password');
    $user = User::register($name, $email, $password);

    expect($user)->toBeInstanceOf(User::class)
        ->and($user->userId())->toBeInstanceOf(UserId::class)
        ->and($user->name())->toBe($name)
        ->and($user->email())->toBe($email)
        ->and($user->password())->toBe($password);
});

it('generates a different identifier for each registration', function () {
    expect(registeredUser()->userId()->equalsTo(registeredUser()->userId()))->toBeFalse();
});

it('records a registration event with the user data', function () {
    $user = registeredUser();
    $events = $user->releaseEvents();

    expect($user)->toBeInstanceOf(EventGenerator::class)
        ->and($events)->toHaveCount(1)
        ->and($events[0])->toBeInstanceOf(UserRegistered::class)
        ->and($events[0]->userId())->toBe($user->userId())
        ->and($events[0]->name())->toBe($user->name())
        ->and($events[0]->email())->toBe($user->email());
});

it('releases the recorded events only once', function () {
    $user = registeredUser();
    $user->releaseEvents();

    expect($user->releaseEvents())->toBe([]);
});

it('rejects a blank name', function (string $name) {
    User::register($name, Email::fromString('john.doe@example.com'), HashedPassword::fromHash('hashed-password'));
})->throws(InvalidUserName::class, 'Invalid user name')->with([
    'empty' => '',
    'spaces' => '   ',
    'new line' => "\n",
]);

it('accepts a name with the maximum length', function () {
    $name = str_repeat('a', User::NAME_MAX_LENGTH);
    $user = User::register($name, Email::fromString('john.doe@example.com'), HashedPassword::fromHash('hashed-password'));

    expect($user->name())->toBe($name);
});

it('counts the name length in characters, not bytes', function () {
    $name = str_repeat('é', User::NAME_MAX_LENGTH);
    $user = User::register($name, Email::fromString('john.doe@example.com'), HashedPassword::fromHash('hashed-password'));

    expect($user->name())->toBe($name);
});

it('rejects a name longer than the maximum length', function () {
    $name = str_repeat('a', User::NAME_MAX_LENGTH + 1);

    expect(fn () => User::register($name, Email::fromString('john.doe@example.com'), HashedPassword::fromHash('hashed-password')))
        ->toThrow(InvalidUserName::class);
});

it('promotes a user to an admin', function () {
    $user = registeredUser();
    $user->releaseEvents();

    $return = $user->promote();
    $events = $user->releaseEvents();

    expect($return)->toBe($user)
        ->and($user->isAdmin())->toBeTrue()
        ->and($events)->toHaveCount(1)
        ->and($events[0])->toBeInstanceOf(UserPromoted::class);
});

it('demotes an admin to a regular user', function () {
    $user = registeredUser();
    $user->promote();
    $user->releaseEvents();

    $return = $user->demote();
    $events = $user->releaseEvents();

    expect($return)->toBe($user)
        ->and($user->isAdmin())->toBeFalse()
        ->and($events)->toHaveCount(1)
        ->and($events[0])->toBeInstanceOf(UserDemoted::class);
});

it('only promotes a regular user', function () {
    $user = registeredUser();
    $user->promote();
    $user->releaseEvents();

    $return = $user->promote();
    $events = $user->releaseEvents();

    expect($return)->toBe($user)
        ->and($user->isAdmin())->toBeTrue()
        ->and($events)->toHaveCount(0);
});

it('only demotes admin user', function () {
    $user = registeredUser();
    $user->releaseEvents();

    $return = $user->demote();
    $events = $user->releaseEvents();

    expect($return)->toBe($user)
        ->and($user->isAdmin())->toBeFalse()
        ->and($events)->toHaveCount(0);
});
