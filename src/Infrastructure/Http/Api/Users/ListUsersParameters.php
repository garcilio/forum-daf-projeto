<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Api\Users;

use App\Infrastructure\Http\Api\PageParameters;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * ListUsersParameters
 *
 * The query string of `GET /api/users`: `filter[...]` and `page[...]`. It is not the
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
     */
    public function __construct(
        #[Assert\Valid]
        public UserFilterParameters $filter = new UserFilterParameters(),
        #[Assert\Valid]
        public PageParameters $page = new PageParameters(),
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
