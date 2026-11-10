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
use App\Application\Identity\UserResource;
use App\Application\Identity\UserView;
use App\Application\Identity\UserWithEmailResource;
use App\Application\Shared\Page;

/**
 * ListUsers
 *
 * Answers a {@see ListUsersQuery} with a page of `users` resources. The email address is
 * only part of them for a caller that may see it.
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
     * @return Page<UserResource|UserWithEmailResource> The page of users that match the query.
     */
    public function __invoke(ListUsersQuery $query): Page
    {
        return $this->users->search($query)->map(
            static fn (UserView $user): UserResource|UserWithEmailResource => $query->withEmail
                ? new UserWithEmailResource($user->id->value(), $user->name, $user->email->value())
                : new UserResource($user->id->value(), $user->name),
        );
    }
}
