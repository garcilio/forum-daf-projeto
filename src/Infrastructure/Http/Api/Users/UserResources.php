<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Api\Users;

use App\Application\Identity\UserView;

/**
 * UserResources
 *
 * Shows a user of the application as a `users` JSON:API resource: with the email address for
 * a caller that may see it, without it for everyone else.
 *
 * @package App\Infrastructure\Http\Api\Users
 */
final readonly class UserResources
{
    /**
     * Builds the resource of a user.
     *
     * @param UserView $user The user to show.
     * @param bool $withEmail Whether the caller may see the email address.
     *
     * @return UserResource|UserWithEmailResource The resource of the user.
     */
    public static function of(UserView $user, bool $withEmail): UserResource|UserWithEmailResource
    {
        return $withEmail
            ? new UserWithEmailResource($user->id->value(), $user->name, $user->email->value())
            : new UserResource($user->id->value(), $user->name);
    }
}
