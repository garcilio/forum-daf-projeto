<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Identity\Exception;

use App\Domain\Identity\Exception\EmailAlreadyRegistered;

it('holds an email already registered error', function () {
    $error = EmailAlreadyRegistered::forAddress('john.doe@example.com');

    expect($error->meta())->toBe(['address' => 'john.doe@example.com'])
        ->and($error->statusCode())->toBe(409)
        ->and($error->source())->toBeNull()
        ->and($error->getPrevious())->toBeNull()
        ->and($error->getCode())->toBe(0)
        ->and($error->getMessage())->toBe('Email already registered')
        ->and($error->details())->toBe('The email "john.doe@example.com" is already registered.')
        ->and($error->code())->toBe('email_already_registered');
});

it('keeps the source and the previous exception', function () {
    $previous = new \RuntimeException('cause');
    $error = EmailAlreadyRegistered::forAddress('john.doe@example.com', 'email', $previous);

    expect($error->source())->toBe('email')
        ->and($error->getPrevious())->toBe($previous);
});
