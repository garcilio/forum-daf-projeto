<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Application\Identity;

use App\Application\Identity\UserView;
use App\Domain\Identity\User;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\HashedPassword;
use App\Domain\Identity\User\UserId;
use JsonSerializable;
use Mockery;

afterEach(fn () => Mockery::close());

arch('it is immutable')
    ->expect(UserView::class)
    ->toBeFinal()
    ->toBeReadonly();

it('shows the user data without the credentials', function () {
    $user = User::register('John Doe', Email::fromString('john.doe@example.com'), HashedPassword::fromHash('$hashed'));

    $view = UserView::fromUser($user);

    expect($view->id)->toBe($user->userId())
        ->and($view->name)->toBe('John Doe')
        ->and($view->email)->toBe($user->email())
        ->and((string) $view->email)->toBe('john.doe@example.com')
        ->and(get_object_vars($view))->not->toHaveKey('password');
});

it('can be converted to JSON', function () {
    $view = new UserView(
        UserId::fromString('0192f0c0-0000-7000-8000-000000000000'),
        'John Doe',
        Email::fromString('john.doe@example.com'),
    );

    expect($view)->toBeInstanceOf(JsonSerializable::class)
        ->and(json_encode($view))->toBe(
            '{"id":"0192f0c0-0000-7000-8000-000000000000","name":"John Doe","email":"john.doe@example.com"}',
        );
});

it('tells whether the user is an admin', function () {
    $user = User::register('John Doe', Email::fromString('john.doe@example.com'), HashedPassword::fromHash('$hashed'));

    expect(UserView::fromUser($user)->admin)->toBeFalse();

    $user->promote();

    expect(UserView::fromUser($user)->admin)->toBeTrue();
});

it('tells whether the user is banned', function () {
    $user = User::register('John Doe', Email::fromString('john.doe@example.com'), HashedPassword::fromHash('$hashed'));

    expect(UserView::fromUser($user)->banned)->toBeFalse();

    $user->ban('Spamming the forum');

    expect(UserView::fromUser($user)->banned)->toBeTrue();
});

it('tells that a user is both an admin and banned', function () {
    $user = User::register('John Doe', Email::fromString('john.doe@example.com'), HashedPassword::fromHash('$hashed'));
    $user->promote();
    $user->ban('Spamming the forum');

    $view = UserView::fromUser($user);

    expect($view->admin)->toBeTrue()
        ->and($view->banned)->toBeTrue();
});

it('tells why and when a banned user was banned', function () {
    $user = User::register('John Doe', Email::fromString('john.doe@example.com'), HashedPassword::fromHash('$hashed'));
    $user->ban('Spamming the forum');

    $view = UserView::fromUser($user);

    expect($view->banReason)->toBe('Spamming the forum')
        ->and($view->bannedAt)->toBe($user->banishment()?->occurredOn());
});

it('has no reason and no date for a user that is not banned', function () {
    $user = User::register('John Doe', Email::fromString('john.doe@example.com'), HashedPassword::fromHash('$hashed'));

    $view = UserView::fromUser($user);

    expect($view->banReason)->toBeNull()
        ->and($view->bannedAt)->toBeNull();
});

it('does not ask the user for a banishment it does not have', function () {
    $user = Mockery::mock(User::class);
    $user->shouldReceive('userId')->andReturn(UserId::generate());
    $user->shouldReceive('name')->andReturn('John Doe');
    $user->shouldReceive('email')->andReturn(Email::fromString('john.doe@example.com'));
    $user->shouldReceive('isAdmin')->andReturn(false);
    $user->shouldReceive('isBanned')->once()->andReturn(false);
    $user->shouldNotReceive('banishment');

    expect(UserView::fromUser($user)->banned)->toBeFalse();
});

it('keeps the reason of the ban out of its JSON', function () {
    $user = User::register('John Doe', Email::fromString('john.doe@example.com'), HashedPassword::fromHash('$hashed'));
    $user->ban('Spamming the forum');

    expect(json_encode(UserView::fromUser($user)))->not->toContain('Spamming');
});
