<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Forum\ReadQuestion;

use App\Domain\Forum\Question\QuestionId;

/**
 * ReadQuestionQuery
 *
 * @package App\Application\Forum\ReadQuestion
 */
final readonly class ReadQuestionQuery
{
    public function __construct(
        public QuestionId $questionId,
    ) {}
}
