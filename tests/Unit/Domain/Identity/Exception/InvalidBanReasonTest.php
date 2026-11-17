<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Identity\Exception;

use App\Domain\AppDomainException;
use App\Domain\Identity\Exception\InvalidBanReason;
use App\Domain\Identity\User\Banishment;
use App\StructuredApiException;

it('is a domain error that tells a client what is wrong', function () {
    $error = InvalidBanReason::blank();

    expect($error)->toBeInstanceOf(AppDomainException::class)
        ->and($error)->toBeInstanceOf(StructuredApiException::class)
        ->and($error->getMessage())->toBe('Invalid ban reason')
        ->and($error->getCode())->toBe(0);
});

it('has a factory method for blank reasons', function () {
    $error = InvalidBanReason::blank('reason');

    expect($error->code())->toBe('invalid_ban_reason_blank')
        ->and($error->details())->toBe('The reason for the ban cannot be blank.')
        ->and($error->statusCode())->toBe(400)
        ->and($error->source())->toBe('reason')
        ->and($error->meta())->toBe([]);
});

it('has a factory method for reasons that are too short', function () {
    $error = InvalidBanReason::tooShort();

    expect($error->code())->toBe('invalid_ban_reason_too_short')
        ->and($error->details())->toBe('The reason for the ban must be at least 10 characters long.')
        ->and($error->statusCode())->toBe(400)
        ->and($error->source())->toBeNull()
        ->and($error->meta())->toBe(['min' => Banishment::REASON_MIN_LENGTH]);
});

it('has a factory method for reasons that are too long', function () {
    $error = InvalidBanReason::tooLong();

    expect($error->code())->toBe('invalid_ban_reason_too_long')
        ->and($error->details())->toBe('The reason for the ban must be at most 255 characters long.')
        ->and($error->statusCode())->toBe(400)
        ->and($error->source())->toBeNull()
        ->and($error->meta())->toBe(['max' => Banishment::REASON_MAX_LENGTH]);
});
