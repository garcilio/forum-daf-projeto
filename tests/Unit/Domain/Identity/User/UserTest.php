<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Identity\User;

use App\Domain\Identity\Event\UserBanned;
use App\Domain\Identity\Event\UserDemoted;
use App\Domain\Identity\Event\UserDetailsUpdated;
use App\Domain\Identity\Event\UserPasswordChanged;
use App\Domain\Identity\Event\UserPromoted;
use App\Domain\Identity\Event\UserRegistered;
use App\Domain\Identity\Exception\BannedUserCannotBePromoted;
use App\Domain\Identity\Exception\InvalidBanReason;
use App\Domain\Identity\Exception\InvalidUserName;
use App\Domain\Identity\User;
use App\Domain\Identity\User\Banishment;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\HashedPassword;
use App\Domain\Identity\User\UserId;
use App\Domain\Shared\Event\EventGenerator;
use ReflectionClass;
use ReflectionProperty;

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

it('updates the name and the email of a user', function () {
    $user = registeredUser();
    $email = Email::fromString('jane.doe@example.com');

    $return = $user->updateDetails('Jane Doe', $email);

    expect($return)->toBe($user)
        ->and($user->name())->toBe('Jane Doe')
        ->and($user->email())->toBe($email);
});

it('keeps the identity, the password and the admin flag when updating the details', function () {
    $user = registeredUser();
    $user->promote();
    $userId = $user->userId();
    $password = $user->password();

    $user->updateDetails('Jane Doe', Email::fromString('jane.doe@example.com'));

    expect($user->userId())->toBe($userId)
        ->and($user->password())->toBe($password)
        ->and($user->isAdmin())->toBeTrue();
});

it('records an event with the new details when they are updated', function () {
    $user = registeredUser();
    $user->releaseEvents();
    $email = Email::fromString('jane.doe@example.com');

    $user->updateDetails('Jane Doe', $email);
    $events = $user->releaseEvents();

    expect($events)->toHaveCount(1)
        ->and($events[0])->toBeInstanceOf(UserDetailsUpdated::class)
        ->and($events[0]->userId())->toBe($user->userId())
        ->and($events[0]->name())->toBe('Jane Doe')
        ->and($events[0]->email())->toBe($email);
});

it('rejects blank details when updating a user', function (string $name) {
    registeredUser()->updateDetails($name, Email::fromString('jane.doe@example.com'));
})->throws(InvalidUserName::class, 'Invalid user name')->with([
    'empty' => '',
    'spaces' => '   ',
    'new line' => "\n",
]);

it('rejects a name longer than the maximum length when updating a user', function () {
    $user = registeredUser();
    $name = str_repeat('a', User::NAME_MAX_LENGTH + 1);

    expect(fn () => $user->updateDetails($name, Email::fromString('jane.doe@example.com')))
        ->toThrow(InvalidUserName::class);
});

it('keeps the details and records no event when the update is rejected', function () {
    $user = registeredUser();
    $user->releaseEvents();

    try {
        $user->updateDetails('', Email::fromString('jane.doe@example.com'));
    } catch (InvalidUserName) {
    }

    expect($user->name())->toBe('John Doe')
        ->and($user->email()->equalsTo(Email::fromString('john.doe@example.com')))->toBeTrue()
        ->and($user->releaseEvents())->toBe([]);
});

it('replaces the password and keeps the rest', function () {
    $user = registeredUser();
    $userId = $user->userId();
    $email = $user->email();
    $password = HashedPassword::fromHash('another-hash');

    $return = $user->changePassword($password);

    expect($return)->toBe($user)
        ->and($user->password())->toBe($password)
        ->and($user->userId())->toBe($userId)
        ->and($user->email())->toBe($email)
        ->and($user->name())->toBe('John Doe');
});

it('records an event, without the password, when the password is changed', function () {
    $user = registeredUser();
    $user->releaseEvents();

    $user->changePassword(HashedPassword::fromHash('another-hash'));
    $events = $user->releaseEvents();

    expect($events)->toHaveCount(1)
        ->and($events[0])->toBeInstanceOf(UserPasswordChanged::class)
        ->and($events[0]->userId)->toBe($user->userId());
});

it('is not banned when it is registered', function () {
    expect(registeredUser()->isBanned())->toBeFalse();
});

it('bans a user', function () {
    $user = registeredUser();
    $user->releaseEvents();

    $return = $user->ban('Spamming the forum');

    expect($return)->toBe($user)
        ->and($user->isBanned())->toBeTrue();
});

it('records an event with the user and the reason when it is banned', function () {
    $user = registeredUser();
    $user->releaseEvents();

    $user->ban('Spamming the forum');
    $events = $user->releaseEvents();

    expect($events)->toHaveCount(1)
        ->and($events[0])->toBeInstanceOf(UserBanned::class)
        ->and($events[0]->userId)->toBe($user->userId())
        ->and($events[0]->reason)->toBe('Spamming the forum');
});

it('keeps the identity, the details, the password and the admin flag when banned', function () {
    $user = registeredUser();
    $user->promote();
    $userId = $user->userId();
    $email = $user->email();
    $password = $user->password();

    $user->ban('Spamming the forum');

    expect($user->userId())->toBe($userId)
        ->and($user->name())->toBe('John Doe')
        ->and($user->email())->toBe($email)
        ->and($user->password())->toBe($password)
        ->and($user->isAdmin())->toBeTrue();
});

it('only bans a user that is not banned', function () {
    $user = registeredUser();
    $user->ban('Spamming the forum');
    $user->releaseEvents();

    $return = $user->ban('Insulting the others');
    $events = $user->releaseEvents();

    expect($return)->toBe($user)
        ->and($user->isBanned())->toBeTrue()
        ->and($events)->toHaveCount(0);
});

it('keeps the first banishment when it is banned again', function () {
    $user = registeredUser();
    $user->ban('Spamming the forum');
    $first = $user->banishment();

    $user->ban('Insulting the others');

    expect($user->banishment())->toBe($first)
        ->and($user->banishment()?->reason())->toBe('Spamming the forum');
});

it('does not touch the banishment of the user when it is promoted, demoted or updated', function () {
    $user = registeredUser();
    $user->promote();
    $user->ban('Spamming the forum');
    $banishment = $user->banishment();

    $user->promote();
    $user->updateDetails('Jane Doe', Email::fromString('jane.doe@example.com'));
    $user->demote();

    expect($user->isBanned())->toBeTrue()
        ->and($user->banishment())->toBe($banishment);
});

it('does not ban a user for a reason that is not valid', function (string $reason) {
    $user = registeredUser();
    $user->releaseEvents();

    expect(fn () => $user->ban($reason))->toThrow(InvalidBanReason::class);

    expect($user->isBanned())->toBeFalse()
        ->and($user->banishment())->toBeNull()
        ->and($user->releaseEvents())->toBe([]);
})->with([
    'blank' => '   ',
    'too short' => 'Spam',
    'too long' => str_repeat('a', Banishment::REASON_MAX_LENGTH + 1),
]);

it('does not promote a banned user', function () {
    $user = registeredUser();
    $user->ban('Spamming the forum');
    $user->releaseEvents();

    expect(fn () => $user->promote())->toThrow(BannedUserCannotBePromoted::class);

    expect($user->isAdmin())->toBeFalse()
        ->and($user->releaseEvents())->toBe([]);
});

it('tells which banned user could not be promoted', function () {
    $user = registeredUser();
    $user->ban('Spamming the forum');

    try {
        $user->promote();
        $error = null;
    } catch (BannedUserCannotBePromoted $error) {
    }

    expect($error?->meta())->toBe(['userId' => $user->userId()->value()]);
});

it('has nothing to promote in a banned admin', function () {
    $user = registeredUser();
    $user->promote();
    $user->ban('Spamming the forum');
    $user->releaseEvents();

    $return = $user->promote();

    expect($return)->toBe($user)
        ->and($user->isAdmin())->toBeTrue()
        ->and($user->releaseEvents())->toBe([]);
});

it('demotes a banned admin', function () {
    $user = registeredUser();
    $user->promote();
    $user->ban('Spamming the forum');
    $user->releaseEvents();

    $user->demote();

    expect($user->isAdmin())->toBeFalse()
        ->and($user->isBanned())->toBeTrue()
        ->and($user->releaseEvents())->toHaveCount(1);
});

it('has no banishment when it is registered', function () {
    expect(registeredUser()->banishment())->toBeNull();
});

it('has the banishment, with the reason, once it is banned', function () {
    $user = registeredUser();
    $user->releaseEvents();

    $user->ban('Spamming the forum');
    $events = $user->releaseEvents();

    expect($user->banishment())->toBeInstanceOf(Banishment::class)
        ->and($user->banishment()?->reason())->toBe('Spamming the forum')
        ->and($events)->toHaveCount(1)
        ->and($user->banishment()?->occurredOn())->toEqual($events[0]->occurredOn());
});

it('has no banishment when the flag says it is not banned, even if the database gave an empty one', function () {
    // The ORM hydrates the embeddable with its properties uninitialized when its columns are NULL.
    $user = registeredUser();
    $empty = (new ReflectionClass(Banishment::class))->newInstanceWithoutConstructor();
    (new ReflectionProperty(User::class, 'banishment'))->setValue($user, $empty);

    expect($user->isBanned())->toBeFalse()
        ->and($user->banishment())->toBeNull();
});
