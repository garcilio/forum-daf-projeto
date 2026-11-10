<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Identity\ListUsers;

use App\Application\Shared\PageRequest;

/**
 * ListUsersQuery
 *
 * Asks for a page of the users, in alphabetical order of their names.
 *
 * @package App\Application\Identity\ListUsers
 */
final readonly class ListUsersQuery
{
    /**
     * @param UserFilter $filter What narrows down the list.
     * @param PageRequest $page The page of the list to show.
     * @param bool $withEmail Whether the caller may see the email addresses.
     */
    public function __construct(
        public UserFilter $filter = new UserFilter(),
        public PageRequest $page = new PageRequest(),
        public bool $withEmail = false,
    ) {
    }
}
