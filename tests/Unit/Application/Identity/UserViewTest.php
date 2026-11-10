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

it('tells whether the user is an admin, and nobody is banned yet', function () {
    $user = User::register('John Doe', Email::fromString('john.doe@example.com'), HashedPassword::fromHash('$hashed'));

    expect(UserView::fromUser($user)->admin)->toBeFalse();

    $user->promote();

    expect(UserView::fromUser($user)->admin)->toBeTrue()
        ->and(UserView::fromUser($user)->banned)->toBeFalse();
});
