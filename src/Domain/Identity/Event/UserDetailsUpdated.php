<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Domain\Identity\Event;

use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\UserId;
use App\Domain\Shared\Event\AbstractDomainEvent;

/**
 * Represents an event that is triggered when a user's details are updated.
 *
 * @package App\Domain\Identity\Event
 */
final readonly class UserDetailsUpdated extends AbstractDomainEvent
{
    public function __construct(
        private UserId $userId,
        private string $name,
        private Email $email
    ) {
        parent::__construct();
    }

    public function userId(): UserId
    {
        return $this->userId;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function email(): Email
    {
        return $this->email;
    }

    /**
     * @inheritDoc
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'userId' => $this->userId,
            'name' => $this->name,
            'email' => $this->email,
        ];
    }
}
