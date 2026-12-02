<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Domain\Forum;

use App\Domain\Forum\Thread\ThreadId;

/**
 * ThreadRepository
 *
 * Provides persistence operations for forum threads.
 *
 * @package App\Domain\Forum
 */
interface ThreadRepository
{
    /**
     * Adds a new thread to the repository.
     *
     * @param Thread $thread
     * @return Thread
     */
    public function add(Thread $thread): Thread;

    /**
     * Finds the thread with the given identifier.
     *
     * @param ThreadId $threadId The identifier to look for.
     *
     * @return Thread|null The thread, or null when there is no thread with that identifier.
     */
    public function findById(ThreadId $threadId): ?Thread;

    /**
     * Finds all threads, most recently created first.
     *
     * @return list<Thread>
     */
    public function findAll(): array;
}
