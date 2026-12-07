<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Forum\ListQuestions;

use App\Application\Shared\PageRequest;

/**
 * QuestionListQuery
 *
 * Asks for a page of the questions, the newest first.
 *
 * @package App\Application\Forum\ListQuestions
 */
final readonly class QuestionListQuery
{
    /**
     * @param PageRequest $pageRequest The page of the list to show.
     * @param QuestionFilter $filter What narrows down the list.
     */
    public function __construct(
        public PageRequest $pageRequest = new PageRequest(),
        public QuestionFilter $filter = new QuestionFilter(),
    ) {
    }
}
