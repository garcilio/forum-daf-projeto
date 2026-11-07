<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Identity\Exception;

use App\Domain\Identity\Exception\InvalidEmailAddress;

it('holds an invalid email address creation error', function () {
    $error = InvalidEmailAddress::forAddress('invalid-email');

    expect($error)->toBeInstanceOf(InvalidEmailAddress::class)
        ->and($error->meta())->toBe(['address' => 'invalid-email'])
        ->and($error->statusCode())->toBe(400)
        ->and($error->source())->toBeNull()
        ->and($error->getPrevious())->toBeNull()
        ->and($error->getCode())->toBe(0)
        ->and($error->getMessage())->toBe('Invalid email address')
        ->and($error->details())->toBe('The email "invalid-email" is not a valid email address.')
        ->and($error->code())->toBe('invalid_email_address');
});

it('keeps the source and the previous exception', function () {
    $previous = new \RuntimeException('cause');
    $error = InvalidEmailAddress::forAddress('invalid-email', 'userEmail', $previous);

    expect($error->source())->toBe('userEmail')
        ->and($error->getPrevious())->toBe($previous);
});
