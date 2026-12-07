<?php

declare(strict_types=1);

namespace App\Application\Forum\ChangeQuestion;

use App\Application\DomainEventDispatcher;
use App\Application\Transaction;
use App\Domain\Forum\QuestionRepository;

final readonly class ChangeQuestionHandler
{
    public function __construct(
        private QuestionRepository $questions,
        private Transaction $transaction,
        private DomainEventDispatcher $eventDispatcher,
    ) {
    }

    public function __invoke(ChangeQuestionCommand $command): void
    {
        $question = $this->questions->withQuestionId($command->questionId);

        if (!$question->user()->userId()->equalsTo($command->actorId)) {
            throw new QuestionChangeDenied('Only the question owner can edit it.');
        }

        $this->transaction->run(fn () => $question->change($command->title, $command->body));

        $this->eventDispatcher->dispatchEventsFrom($question);
    }
}
