<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Identity\Exception;

use App\Domain\Identity\Exception\InvalidPassword;
use App\Domain\Identity\User\PlainPassword;

it('holds a generic plain password input error', function () {
    $exception = new InvalidPassword('invalid charset used');

    expect($exception)->toBeInstanceOf(InvalidPassword::class)
        ->and($exception->getMessage())->toBe('invalid charset used')
        ->and($exception->getCode())->toBe(0)
        ->and($exception->code())->toBe('invalid_password')
        ->and($exception->details())->toBe('The password is not valid. Use a different password and try again.')
        ->and($exception->statusCode())->toBe(400)
        ->and($exception->source())->toBeNull()
        ->and($exception->meta())->toBe([]);
});

it('has a factory method for short passwords', function () {
    $exception = InvalidPassword::passwordTooShort('userPassword');

    expect($exception)->toBeInstanceOf(InvalidPassword::class)
        ->and($exception->getMessage())->toBe('Password is too short')
        ->and($exception->code())->toBe('invalid_password_too_short')
        ->and($exception->details())->toBe('The password is too short. Password must be at least 8 characters long.')
        ->and($exception->statusCode())->toBe(400)
        ->and($exception->source())->toBe('userPassword')
        ->and($exception->meta())->toBe(['min' => PlainPassword::MIN]);
});

it('has a factory method for long passwords', function () {
    $exception = InvalidPassword::passwordTooLong('userPassword');

    expect($exception)->toBeInstanceOf(InvalidPassword::class)
        ->and($exception->getMessage())->toBe('Password is too long')
        ->and($exception->code())->toBe('invalid_password_too_long')
        ->and($exception->details())->toBe('The password is too long. Password must be at most 4096 bytes long.')
        ->and($exception->statusCode())->toBe(400)
        ->and($exception->source())->toBe('userPassword')
        ->and($exception->meta())->toBe(['max' => PlainPassword::MAX]);
});

it('has a factory method for empty hashes', function () {
    $exception = InvalidPassword::emptyHash();

    expect($exception->code())->toBe('invalid_password_hash')
        ->and($exception->statusCode())->toBe(500);
});

it('has a factory method for an incorrect current password', function () {
    $exception = InvalidPassword::incorrect('currentPassword');

    expect($exception->getMessage())->toBe('Password is incorrect')
        ->and($exception->code())->toBe('incorrect_password')
        ->and($exception->details())->toBe('The current password is not correct.')
        ->and($exception->statusCode())->toBe(400)
        ->and($exception->source())->toBe('currentPassword');
});
