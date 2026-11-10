<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Identity\CountUsers;

use App\Application\Identity\UserReader;
use App\Application\Identity\UserTotals;

/**
 * CountUsers
 *
 * Answers a {@see CountUsersQuery} with the {@see UserTotals}.
 *
 * @package App\Application\Identity\CountUsers
 */
final readonly class CountUsers
{
    public function __construct(private UserReader $users)
    {
    }

    /**
     * Counts the users.
     *
     * @return UserTotals How many users there are, how many are admins and how many are banned.
     */
    public function __invoke(CountUsersQuery $query): UserTotals
    {
        return $this->users->totals();
    }
}
