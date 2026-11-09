<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Identity\Exception;

use App\Domain\Identity\Exception\UserNotFound;
use RuntimeException;

it('holds a user not found error', function () {
    $error = UserNotFound::withIdentifier('01a1b891-8091-720f-932d-224cd53a3f69');

    expect($error->meta())->toBe(['userId' => '01a1b891-8091-720f-932d-224cd53a3f69'])
        ->and($error->statusCode())->toBe(404)
        ->and($error->source())->toBeNull()
        ->and($error->getPrevious())->toBeNull()
        ->and($error->getMessage())->toBe('User not found')
        ->and($error->details())->toBe('There is no user with the identifier "01a1b891-8091-720f-932d-224cd53a3f69".')
        ->and($error->code())->toBe('user_not_found');
});

it('keeps the source and the previous exception', function () {
    $previous = new RuntimeException('cause');

    $error = UserNotFound::withIdentifier('abc', '/data/id', $previous);

    expect($error->source())->toBe('/data/id')
        ->and($error->getPrevious())->toBe($previous);
});
