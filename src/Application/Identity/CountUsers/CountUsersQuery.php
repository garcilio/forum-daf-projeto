<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Identity\CountUsers;

/**
 * CountUsersQuery
 *
 * Asks for the totals of the users: how many there are, how many are admins and how many are
 * banned. It narrows nothing down, the totals are always of every user.
 *
 * @package App\Application\Identity\CountUsers
 */
final readonly class CountUsersQuery
{
}
