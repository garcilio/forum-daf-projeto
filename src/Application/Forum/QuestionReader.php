<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Forum;

use App\Application\Forum\ListQuestions\QuestionListQuery;
use App\Application\Shared\Page;

/**
 * QuestionReader
 *
 * @package App\Application\Forum
 */
interface QuestionReader
{

    /**
     * Searches for questions matching the given list query and returns a paginated result page.
     *
     * @param QuestionListQuery $query Criteria, filters, sorting, and pagination options for the question list.
     *
     * @return Page<QuestionView> Paginated collection of matching questions.
     */
    public function search(QuestionListQuery $query): Page;
}
