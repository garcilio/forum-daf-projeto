<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Identity\Exception;

use App\Domain\Identity\Exception\InvalidUserName;
use App\Domain\Identity\User;

it('has a factory method for blank names', function () {
    $error = InvalidUserName::blank('userName');

    expect($error)->toBeInstanceOf(InvalidUserName::class)
        ->and($error->getMessage())->toBe('Invalid user name')
        ->and($error->getCode())->toBe(0)
        ->and($error->code())->toBe('invalid_user_name_blank')
        ->and($error->details())->toBe('The user name cannot be blank.')
        ->and($error->statusCode())->toBe(400)
        ->and($error->source())->toBe('userName')
        ->and($error->meta())->toBe([]);
});

it('has a factory method for names that are too long', function () {
    $error = InvalidUserName::tooLong();

    expect($error->code())->toBe('invalid_user_name_too_long')
        ->and($error->details())->toBe('The user name must be at most 255 characters long.')
        ->and($error->statusCode())->toBe(400)
        ->and($error->source())->toBeNull()
        ->and($error->meta())->toBe(['max' => User::NAME_MAX_LENGTH]);
});
