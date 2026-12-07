<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Domain\Forum;

use App\Domain\Forum\Question\QuestionId;

/**
 * QuestionRepository
 *
 * @package App\Domain\Forum
 */
interface QuestionRepository
{

    /**
     * Adds the given question to the collection and returns it.
     *
     * @param Question $question
     * @return Question The persisted question
     */
    public function add(Question $question): Question;

    public function withQuestionId(QuestionId $questionId): Question;

    public function remove(Question $question): void;
}
