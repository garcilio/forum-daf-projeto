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

/**
 * UserBanned
 *
 * @package App\Domain\Identity\Event
 */
final readonly class UserBanned extends AbstractDomainEvent
{

    public function __construct(
        public UserId $userId,
        public string $reason,
    ) {
        parent::__construct();
    }

    /**
     * @inheritDoc
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'userId' => $this->userId,
            'reason' => $this->reason,
        ];
    }
}
