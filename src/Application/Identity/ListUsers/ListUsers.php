<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Identity\ListUsers;

use App\Application\Identity\UserReader;
use App\Application\Identity\UserView;
use App\Application\Shared\Page;

/**
 * ListUsers
 *
 * Answers a {@see ListUsersQuery} with a page of the users that match. How they are shown, as a
 * web page or as JSON:API, with the email address or not, is up to the caller.
 *
 * @package App\Application\Identity\ListUsers
 */
final readonly class ListUsers
{
    public function __construct(private UserReader $users)
    {
    }

    /**
     * Lists the users.
     *
     * @return Page<UserView> The page of users that match the query.
     */
    public function __invoke(ListUsersQuery $query): Page
    {
        return $this->users->search($query);
    }
}
