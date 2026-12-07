<?php

declare(strict_types=1);

namespace App\Application\Forum\ChangeQuestion;

use App\Application\DomainEventDispatcher;
use App\Application\Transaction;
use App\Domain\Forum\QuestionRepository;
use App\Domain\Identity\UserRepository;

final class ChangeQuestionHandler
{
    public function __construct(
        private readonly QuestionRepository $questions,
        private readonly UserRepository $users,
        private readonly Transaction $transaction,
        private readonly DomainEventDispatcher $eventDispatcher
    ) {}

    public function __invoke(ChangeQuestionCommand $command): void
    {
        $question = $this->questions->withQuestionId($command->questionId);
        $user = $this->users->findById($command->userId);

        if (!$question->user()->userId()->equalsTo($user->userId())) {
            throw new \DomainException('You cannot change this question.');
        }

        $this->transaction->run(
            fn() => $question->change($command->title, $command->body)
        );

        $this->eventDispatcher->dispatchEventsFrom($question);
    }
}
