<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Domain\Forum\Event;

use App\Domain\Forum\Thread\ThreadId;
use App\Domain\Identity\User\UserId;
use App\Domain\Shared\Event\AbstractDomainEvent;

/**
 * ThreadCreated
 *
 * @package App\Domain\Forum\Event
 */
final readonly class ThreadCreated extends AbstractDomainEvent
{
    public function __construct(
        private ThreadId $threadId,
        private UserId $authorId,
        private string $title,
    ) {
        parent::__construct();
    }

    public function threadId(): ThreadId
    {
        return $this->threadId;
    }

    public function authorId(): UserId
    {
        return $this->authorId;
    }

    public function title(): string
    {
        return $this->title;
    }

    /**
     * @inheritDoc
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'threadId' => $this->threadId,
            'authorId' => $this->authorId,
            'title' => $this->title,
        ];
    }
}
