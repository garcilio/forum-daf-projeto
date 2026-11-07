<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Identity\User;

use App\Domain\Identity\Event\UserRegistered;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\HashedPassword;
use App\Domain\Identity\User\User;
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
