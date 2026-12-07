<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Forum\GetThread;

use App\Application\Forum\ThreadView;
use App\Domain\Forum\Thread\ThreadId;
use App\Domain\Forum\ThreadRepository;
use App\Domain\Shared\Exception\InvalidAggregateIdentifier;

/**
 * GetThread
 *
 * Answers a {@see GetThreadQuery}. A query is not a command: it has no handler.
 *
 * @package App\Application\Forum\GetThread
 */
final readonly class GetThread
{
    public function __construct(private ThreadRepository $threads)
    {
    }

    /**
     * Shows a thread.
     *
     * @param GetThreadQuery $query Query containing the thread identifier.
     *
     * @return ThreadView|null The thread view, or null when there is no thread with that identifier.
     */
    public function __invoke(GetThreadQuery $query): ?ThreadView
    {
        try {
            $thread = $this->threads->findById(ThreadId::fromString($query->threadId));
        } catch (InvalidAggregateIdentifier) {
            return null;
        }

        return $thread === null ? null : ThreadView::fromThread($thread);
    }
}
