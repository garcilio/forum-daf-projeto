<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Forum;

use App\Application\Forum\ListQuestions\QuestionFilter;
use App\Application\Forum\ListQuestions\QuestionListQuery;
use App\Application\Shared\PageRequest;
use App\Domain\Identity\User\UserId;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * QuestionListParameters
 *
 * The `q` (text to search by) and `page` (number of the page) query parameters of the pages
 * of the site that list questions.
 *
 * @package App\Infrastructure\Http\Forum
 */
final readonly class QuestionListParameters
{
    /** How many questions a page of the site shows. */
    public const int PAGE_SIZE = 10;

    /** The longest text the list is searched by. */
    public const int TEXT_MAX_LENGTH = 100;

    /**
     * @param string|null $q Text a question's title or body must contain.
     * @param int $page The number of the page to show, from 1.
     */
    public function __construct(
        #[Assert\Length(max: self::TEXT_MAX_LENGTH)]
        public ?string $q = null,
        #[Assert\Positive]
        public int $page = 1,
    ) {
    }

    /**
     * Returns the query of the list the parameters ask for.
     *
     * @param UserId|null $owner Only the questions of this user, or null for everyone's.
     *
     * @return QuestionListQuery The query.
     */
    public function toQuery(?UserId $owner = null): QuestionListQuery
    {
        return new QuestionListQuery(
            new PageRequest($this->page, self::PAGE_SIZE),
            new QuestionFilter($this->q, $owner),
        );
    }
}
