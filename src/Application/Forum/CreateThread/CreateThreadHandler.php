<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Forum\CreateThread;

use App\Application\DomainEventDispatcher;
use App\Application\Forum\ThreadView;
use App\Application\Transaction;
use App\Domain\Forum\Thread;
use App\Domain\Forum\ThreadRepository;
use App\Domain\Identity\Exception\UserNotFound;
use App\Domain\Identity\UserRepository;

/**
 * CreateThreadHandler
 *
 * @package App\Application\Forum\CreateThread
 */
final readonly class CreateThreadHandler
{
    /**
     * @param UserRepository $userRepository Finds the author of the thread.
     * @param ThreadRepository $threadRepository Stores the new thread.
     * @param Transaction $transaction Persists the new thread atomically.
     * @param DomainEventDispatcher $dispatcher Dispatches the events recorded by the thread.
     */
    public function __construct(
        private UserRepository $userRepository,
        private ThreadRepository $threadRepository,
        private Transaction $transaction,
        private DomainEventDispatcher $dispatcher,
    ) {
    }

    /**
     * Creates a new thread authored by the user identified in the command.
     *
     * @param CreateThreadCommand $command Command containing the thread data.
     *
     * @return ThreadView The view of the newly created thread.
     *
     * @throws UserNotFound If there is no user with the author identifier.
     */
    public function __invoke(CreateThreadCommand $command): ThreadView
    {
        $author = $this->userRepository->findById($command->authorId);

        if ($author === null) {
            throw UserNotFound::withIdentifier($command->authorId->value());
        }

        $thread = Thread::create($command->title, $command->content, $author);

        $this->transaction->run(function () use ($thread): void {
            $this->threadRepository->add($thread);
        });

        $this->dispatcher->dispatch(...$thread->releaseEvents());

        return ThreadView::fromThread($thread);
    }
}
