<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Api\Forum\Question;

use App\Infrastructure\Http\Api\PageParameters;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * ListQuestionParameters
 *
 * The query string of `GET /api/questions`: `page[...]` and `filter[...]`.
 *
 * @package App\Infrastructure\Http\Api\Forum\Question
 */
final class ListQuestionParameters
{

    /**
     * @param PageParameters $page The page to show.
     * @param QuestionFilterParameters $filter What narrows down the list.
     */
    public function __construct(
        #[Assert\Valid]
        public PageParameters $page = new PageParameters(),
        #[Assert\Valid]
        public QuestionFilterParameters $filter = new QuestionFilterParameters(),
    ) {
    }

    /**
     * Returns the query parameters, besides the page ones, that were asked for, to keep them
     * in the links of the other pages.
     *
     * @return array{filter?: array<string, string>}
     */
    public function toQuery(): array
    {
        $filter = $this->filter->toQuery();

        return $filter === [] ? [] : ['filter' => $filter];
    }
}
