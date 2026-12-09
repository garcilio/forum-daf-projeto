<?php

declare(strict_types=1);

namespace App\Application\Forum\AssignTag;

use App\Domain\Forum\QuestionRepository;
use App\Domain\Forum\TagRepository;
use App\Domain\Shared\Transaction\Transaction;

final readonly class AssignTagHandler
{
    public function __construct(
        private QuestionRepository $questions,
        private TagRepository $tags,
        private Transaction $transaction,
    ) {
    }

    public function __invoke(AssignTagCommand $command): void
    {
        $question = $this->questions->withQuestionId($command->questionId);

        if (!$question->user()->userId()->equalsTo($command->actorId)) {
            throw new \DomainException('Only the question owner can assign tags.');
        }

        $tag = $this->tags->withId($command->tagId);

        $this->transaction->run(
            fn () => $question->addTag($tag)
        );
    }
}
