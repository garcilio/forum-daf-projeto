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
use App\Domain\Identity\Exception\BannedUserCannotBePromoted;
use App\Domain\Identity\User\UserId;
use App\StructuredApiException;

it('is a domain error that tells a client what is wrong', function () {
    $userId = UserId::generate();

    $error = BannedUserCannotBePromoted::withIdentifier($userId->value());

    expect($error)->toBeInstanceOf(AppDomainException::class)
        ->and($error)->toBeInstanceOf(StructuredApiException::class)
        ->and($error->getMessage())->toBe('Banned user cannot be promoted')
        ->and($error->code())->toBe('banned_user_cannot_be_promoted')
        ->and($error->statusCode())->toBe(409)
        ->and($error->details())->toBe(sprintf('The user "%s" is banned and cannot be promoted.', $userId->value()))
        ->and($error->source())->toBeNull()
        ->and($error->meta())->toBe(['userId' => $userId->value()]);
});

it('tells where the error comes from', function () {
    $error = BannedUserCannotBePromoted::withIdentifier(UserId::generate()->value(), 'id');

    expect($error->source())->toBe('id');
});
