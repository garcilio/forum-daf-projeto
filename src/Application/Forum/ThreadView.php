<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Forum;

use App\Domain\Forum\Thread;
use DateTimeImmutable;

/**
 * ThreadView
 *
 * Read model of a forum thread, safe to hand to the presentation layer.
 *
 * @package App\Application\Forum
 */
final readonly class ThreadView
{
    public function __construct(
        public string $id,
        public string $title,
        public string $content,
        public string $authorName,
        public DateTimeImmutable $createdAt,
    ) {
    }

    /**
     * Creates the view of a domain thread.
     *
     * @param Thread $thread The domain thread.
     *
     * @return self The thread view.
     */
    public static function fromThread(Thread $thread): self
    {
        return new self(
            $thread->threadId()->value(),
            $thread->title(),
            $thread->content(),
            $thread->author()->name(),
            $thread->createdAt(),
        );
    }
}
