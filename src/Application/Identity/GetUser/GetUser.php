<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Identity\GetUser;

use App\Application\Identity\UserView;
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
     * Shows a user. How it is shown, as a web page or as JSON:API, is up to the caller.
     *
     * @throws UserNotFound When there is no user with that identifier.
     */
    public function __invoke(GetUserQuery $query): UserView
    {
        try {
            $user = $this->users->findById(UserId::fromString($query->userId));
        } catch (InvalidAggregateIdentifier $invalid) {
            throw UserNotFound::withIdentifier($query->userId, previous: $invalid);
        }

        if ($user === null) {
            throw UserNotFound::withIdentifier($query->userId);
        }

        return UserView::fromUser($user);
    }
}
