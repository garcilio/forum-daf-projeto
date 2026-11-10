<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Identity;

use InvalidArgumentException;

/**
 * UserTotals
 *
 * How many users there are, and how many of them are admins and banned. The admins and the
 * banned are among the total, and a user can be both.
 *
 * @package App\Application\Identity
 */
final readonly class UserTotals
{
    /**
     * @param int $total Every user.
     * @param int $admins The users that are admins.
     * @param int $banned The users that are banned.
     *
     * @throws InvalidArgumentException When a count is negative or there are more admins or banned than users.
     */
    public function __construct(
        public int $total,
        public int $admins,
        public int $banned,
    ) {
        foreach ([$total, $admins, $banned] as $count) {
            if ($count < 0) {
                throw new InvalidArgumentException('A total of users cannot be negative.');
            }
        }

        if ($admins > $total || $banned > $total) {
            throw new InvalidArgumentException('There cannot be more admins or banned users than users.');
        }
    }
}
