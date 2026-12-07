<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Forum\RemoveQuestion;

use App\Application\Transaction;
use App\Domain\Forum\QuestionRepository;

final readonly class RemoveQuestionHandler
{
    public function __construct(
        private QuestionRepository $questions,
        private Transaction $transaction,
    ) {
    }

    public function __invoke(RemoveQuestionCommand $command): void
    {
        $question = $this->questions->withQuestionId($command->questionId);

        if (!$command->isAdmin && !$question->user()->userId()->equalsTo($command->actorId)) {
            throw new QuestionRemovalDenied('Only the question owner or an administrator can remove it.');
        }

        $this->transaction->run(fn () => $this->questions->remove($question));
    }
}