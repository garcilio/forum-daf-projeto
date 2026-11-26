<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Identity;

use App\Domain\Identity\User;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\UserId;
use DateTimeImmutable;
use JsonSerializable;

/**
 * UserView
 *
 * Read model of a user, safe to show to a caller (an endpoint response or a CLI output):
 * immutable values only, and no credentials. The identifier and the email are the domain's
 * value objects, which can be used as strings and are serialized as such.
 *
 * @package App\Application\Identity
 */
final readonly class UserView implements JsonSerializable
{
    /**
     * @param UserId $id The user identifier.
     * @param string $name The user's display name.
     * @param Email $email The user's email address.
     * @param bool $admin Whether the user is an admin.
     * @param bool $banned Whether the user is banned.
     * @param string|null $banReason Why the user was banned. Null when the user is not banned.
     * @param DateTimeImmutable|null $bannedAt When the user was banned. Null when the user is not banned.
     */
    public function __construct(
        public UserId $id,
        public string $name,
        public Email $email,
        public bool $admin = false,
        public bool $banned = false,
        public ?string $banReason = null,
        public ?DateTimeImmutable $bannedAt = null,
    ) {
    }

    /**
     * Builds the view of a user.
     *
     * @param User $user The user to show.
     *
     * @return UserView The view of the user.
     */
    public static function fromUser(User $user): self
    {
        $banned = $user->isBanned();
        $banishment = $banned ? $user->banishment() : null;

        return new self(
            $user->userId(),
            $user->name(),
            $user->email(),
            $user->isAdmin(),
            $banned,
            $banishment?->reason(),
            $banishment?->occurredOn(),
        );
    }

    /**
     * Builds the view of a user.
     *
     * @param array{userId: string, name: string, email: string} $row
     *
     * @return UserView The view of the user.
     */
    public static function fromRow(array $row): self
    {
        return new self(
            id: UserId::fromString($row['userid']),
            name: $row['name'],
            email: Email::fromString($row['email']),
            admin: false,
            banned: false,
        );
    }

    /**
     * @inheritDoc
     *
     * @return array{id: string, name: string, email: string}
     */
    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id->value(),
            'name' => $this->name,
            'email' => $this->email->value(),
        ];
    }
}
