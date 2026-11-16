<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Identity;

use App\Application\Identity\ListUsers\ListUsersQuery;
use App\Application\Shared\Page;

/**
 * UserReader
 *
 * The port the user queries ({@see ListUsers\ListUsers}, {@see CountUsers\CountUsers}) read the
 * users through. It reads what they show straight from where it is kept, without building the
 * User aggregate, so it is not the UserRepository.
 *
 * @package App\Application\Identity
 */
interface UserReader
{
    /**
     * Searches the users the query asks for.
     *
     * The users are in alphabetical order of their names, whatever the case, and users with
     * the same name keep a stable order, so a user never shows up on two pages. A page after
     * the last one is empty, but still tells how many users there are.
     *
     * @param ListUsersQuery $query What to search for, and the page to return.
     *
     * @return Page<UserView> The page of users that match.
     */
    public function search(ListUsersQuery $query): Page;

    /**
     * Counts the users: all of them, the admins and the banned.
     *
     * The count is of every user there is, whatever the filters of a list.
     *
     * @return UserTotals The totals of the users.
     */
    public function totals(): UserTotals;
}
