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
 * @package App\Application\Forum\ReadQuestion
 */
final class ReadQuestion
{
    public function __construct(private QuestionRepository $questions)
    {
    }

    public function query(ReadQuestionQuery $query): QuestionView
    {
        $question =  $this->questions->withQuestionId($query->questionId);
        return QuestionView::fromQuestion($question);
    }
}
