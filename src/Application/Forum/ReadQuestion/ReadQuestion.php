<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Forum\ReadQuestion;

use App\Application\Forum\QuestionView;
use App\Domain\Forum\QuestionRepository;

/**
 * ReadQuestion
 *
 * Answers a {@see ReadQuestionQuery}. A query is not a command: it has no handler, and the class
 * that answers it is named after the use case.
 *
 * @package App\Application\Forum\ReadQuestion
 */
final readonly class ReadQuestion
{
    public function __construct(private QuestionRepository $questions)
    {
    }

    public function __invoke(ReadQuestionQuery $query): QuestionView
    {
        $question =  $this->questions->withQuestionId($query->questionId);
        return QuestionView::fromQuestion($question);
    }
}
