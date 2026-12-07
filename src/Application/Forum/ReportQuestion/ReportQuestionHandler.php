<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Forum\ReportQuestion;

use App\Application\Transaction;
use App\Domain\Forum\QuestionReport;
use App\Domain\Forum\QuestionReportRepository;
use App\Domain\Forum\QuestionRepository;
use App\Domain\Identity\UserRepository;

final readonly class ReportQuestionHandler
{
    public function __construct(
        private QuestionRepository $questions,
        private UserRepository $users,
        private QuestionReportRepository $reports,
        private Transaction $transaction,
    ) {
    }

    public function __invoke(ReportQuestionCommand $command): void
    {
        $question = $this->questions->withQuestionId($command->questionId);
        if ($question->user()->userId()->equalsTo($command->reporterId)) {
            throw new QuestionReportDenied('A question owner cannot report their own question.');
        }

        $reporter = $this->users->withUserId($command->reporterId);
        $report = QuestionReport::create($question, $reporter, $command->reason);
        $this->transaction->run(fn () => $this->reports->add($report));
    }
}