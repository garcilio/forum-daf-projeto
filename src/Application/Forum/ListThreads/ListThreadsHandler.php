<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Forum\ListThreads;

use App\Application\Forum\ThreadView;
use App\Domain\Forum\ThreadRepository;

/**
 * ListThreadsHandler
 *
 * @package App\Application\Forum\ListThreads
 */
final readonly class ListThreadsHandler
{
    public function __construct(private ThreadRepository $threads)
    {
    }

    /**
     * Lists all threads, most recently created first.
     *
     * @return list<ThreadView> The thread views.
     */
    public function __invoke(): array
    {
        return array_map(
            ThreadView::fromThread(...),
            $this->threads->findAll(),
        );
    }
}
