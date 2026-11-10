<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Application\Identity;

use App\Application\Identity\UserTotals;
use InvalidArgumentException;

arch('the totals are immutable')
    ->expect(UserTotals::class)
    ->toBeFinal()
    ->toBeReadonly();

it('keeps the counts', function () {
    $totals = new UserTotals(10, 3, 2);

    expect($totals->total)->toBe(10)
        ->and($totals->admins)->toBe(3)
        ->and($totals->banned)->toBe(2);
});

it('accepts no users at all', function () {
    expect((new UserTotals(0, 0, 0))->total)->toBe(0);
});

it('rejects a negative count', function (int $total, int $admins, int $banned) {
    new UserTotals($total, $admins, $banned);
})->with([[-1, 0, 0], [1, -1, 0], [1, 0, -1]])->throws(InvalidArgumentException::class);

it('rejects more admins or banned users than users', function (int $admins, int $banned) {
    new UserTotals(2, $admins, $banned);
})->with([[3, 0], [0, 3]])->throws(InvalidArgumentException::class);
