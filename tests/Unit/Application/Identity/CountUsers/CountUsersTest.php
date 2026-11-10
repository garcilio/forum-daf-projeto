<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Application\Identity\CountUsers;

use App\Application\Identity\CountUsers\CountUsers;
use App\Application\Identity\CountUsers\CountUsersQuery;
use App\Application\Identity\UserReader;
use App\Application\Identity\UserTotals;
use Mockery;

arch('the use case is immutable')
    ->expect(CountUsers::class)
    ->toBeFinal()
    ->toBeReadonly();

it('answers with the totals the reader counts', function () {
    $totals = new UserTotals(10, 3, 2);
    $reader = Mockery::mock(UserReader::class);
    $reader->shouldReceive('totals')->once()->andReturn($totals);

    expect((new CountUsers($reader))(new CountUsersQuery()))->toBe($totals);
});
