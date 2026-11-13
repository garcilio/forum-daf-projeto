<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Forum\PostQuestion;

use App\Application\DomainEventDispatcher;
use App\Application\Forum\QuestionView;
use App\Application\Transaction;
use App\Domain\Forum\Question;
use App\Domain\Forum\Question\QuestionId;
use App\Domain\Forum\QuestionRepository;
use App\Domain\Identity\UserRepository;

/**
 * PostQuestionHandler
 *
 * @package App\Application\Forum\PostQuestion
 */
final class PostQuestionHandler
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly QuestionRepository $questions,
        private readonly Transaction $transaction,
        private readonly DomainEventDispatcher $eventDispatcher
    ) {
    }

    public function __invoke(PostQuestionCommand $command): QuestionView
    {
        $user = $this->users->findById($command->userId);
        $question = $this->transaction->run(
            fn() => $this->questions->add(Question::createFromPost($user, $command->title, $command->body))
        );
        $this->eventDispatcher->dispatchEventsFrom($question);

        return QuestionView::fromQuestion($question);
    }
}
