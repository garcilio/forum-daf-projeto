<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Domain\Identity\Event;

use App\Domain\Identity\User\UserId;
use App\Domain\Shared\Event\AbstractDomainEvent;
use App\Domain\Shared\Event\DomainEvent;

/**
 * UserPasswordChanged
 *
 * Carries no password, not even the hash.
 *
 * @package App\Domain\Identity\Event
 */
final readonly class UserPasswordChanged extends AbstractDomainEvent implements DomainEvent
{
    public function __construct(
        public UserId $userId,
    ) {
        parent::__construct();
    }

    /**
     * @inheritDoc
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return ['userId' => $this->userId];
    }
}
