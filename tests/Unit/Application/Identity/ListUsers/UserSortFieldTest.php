<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Application\Identity\ListUsers;

use App\Application\Identity\ListUsers\UserSortField;

it('is sorted by the name or the email address', function () {
    expect(UserSortField::Name->value)->toBe('name')
        ->and(UserSortField::Email->value)->toBe('email')
        ->and(UserSortField::cases())->toHaveCount(2);
});

it('is found by the name the API gives it', function () {
    expect(UserSortField::tryFrom('email'))->toBe(UserSortField::Email)
        ->and(UserSortField::tryFrom('password'))->toBeNull();
});

it('needs to see the email addresses only to sort by them', function () {
    expect(UserSortField::Email->needsEmail())->toBeTrue()
        ->and(UserSortField::Name->needsEmail())->toBeFalse();
});