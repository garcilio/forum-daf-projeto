<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Identity\GetUser;

use App\Application\Identity\UserResource;
use App\Application\Identity\UserWithEmailResource;
use App\Domain\Identity\Exception\UserNotFound;
use App\Domain\Identity\User\UserId;
use App\Domain\Identity\UserRepository;
use App\Domain\Shared\Exception\InvalidAggregateIdentifier;

/**
 * GetUser
 *
 * Answers a {@see GetUserQuery}. A query is not a command: it has no handler, and the class
 * that answers it is named after the use case.
 *
 * @package App\Application\Identity\GetUser
 */
final readonly class GetUser
{
    public function __construct(private UserRepository $users)
    {
    }

    /**
     * Shows a user.
     *
     * @throws UserNotFound When there is no user with that identifier.
     */
    public function __invoke(GetUserQuery $query): UserResource|UserWithEmailResource
    {
        try {
            $user = $this->users->findById(UserId::fromString($query->userId));
        } catch (InvalidAggregateIdentifier $invalid) {
            throw UserNotFound::withIdentifier($query->userId, previous: $invalid);
        }

        if ($user === null) {
            throw UserNotFound::withIdentifier($query->userId);
        }

        if ($query->withEmail) {
            return new UserWithEmailResource($user->userId()->value(), $user->name(), $user->email()->value());
        }

        return new UserResource($user->userId()->value(), $user->name());
    }
}
