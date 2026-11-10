<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Api\Users;

use App\Application\Identity\ListUsers\UserSortField;
use App\Application\Shared\Sort;
use App\Infrastructure\Http\Api\PageParameters;
use App\Infrastructure\Http\Api\Sorting\Sortable;
use App\Infrastructure\Http\Api\Sorting\SortParser;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * ListUsersParameters
 *
 * The query string of `GET /api/users`: `filter[...]`, `sort` and `page[...]`. It is not the
 * application's ListUsersQuery, which also tells whether the caller may see the email
 * addresses: that comes from the access token, never from the query string.
 *
 * @package App\Infrastructure\Http\Api\Users
 */
final readonly class ListUsersParameters
{
    /**
     * @param UserFilterParameters $filter What narrows down the list.
     * @param PageParameters $page The page to show.
     * @param string|null $sort The fields to sort by, as in `-name,email`: see {@see UserSortField}.
     */
    public function __construct(
        #[Assert\Valid]
        public UserFilterParameters $filter = new UserFilterParameters(),
        #[Assert\Valid]
        public PageParameters $page = new PageParameters(),
        #[Sortable(UserSortField::class)]
        public ?string $sort = null,
    ) {
    }

    /**
     * Returns what the parameters ask to sort by.
     *
     * @return Sort|null The sort, or null when the parameters ask for none and the list
     *                   falls back to its own.
     */
    public function toSort(): ?Sort
    {
        if ($this->sort === null || trim($this->sort) === '') {
            return null;
        }

        return SortParser::parse($this->sort, UserSortField::class);
    }

    /**
     * Returns the query parameters, besides the page ones, that were asked for, to keep them
     * in the links of the other pages.
     *
     * @return array{filter?: array<string, string>, sort?: string}
     */
    public function toQuery(): array
    {
        $query = [];

        $filter = $this->filter->toQuery();
        if ($filter !== []) {
            $query['filter'] = $filter;
        }

        $sort = $this->toSort();
        if ($sort !== null) {
            $query['sort'] = SortParser::format($sort);
        }

        return $query;
    }
}
