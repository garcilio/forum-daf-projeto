<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Identity\ListUsers;

use App\Application\Exception\SortNotAllowed;
use App\Application\Shared\PageRequest;
use App\Application\Shared\Sort;
use InvalidArgumentException;

/**
 * ListUsersQuery
 *
 * Asks for a page of the users, sorted by what the caller picks or, if it picks nothing, in
 * alphabetical order of their names.
 *
 * @package App\Application\Identity\ListUsers
 */
final readonly class ListUsersQuery
{
    /** @var Sort The order of the list: never null, the query falls back to the names. */
    public Sort $sort;

    /**
     * @param UserFilter $filter What narrows down the list.
     * @param PageRequest $page The page of the list to show.
     * @param bool $withEmail Whether the caller may see the email addresses.
     * @param Sort|null $sort What to sort by, or null for the names, A to Z. Only
     *                        {@see UserSortField} cases are fields of this list.
     *
     * @throws InvalidArgumentException When the sort is by something that is not a user sort field.
     * @throws SortNotAllowed When the sort is by the email addresses and the caller may not see them.
     */
    public function __construct(
        public UserFilter $filter = new UserFilter(),
        public PageRequest $page = new PageRequest(),
        public bool $withEmail = false,
        ?Sort $sort = null,
    ) {
        $sort ??= Sort::by(UserSortField::Name);

        foreach ($sort as $key) {
            if (!$key->field instanceof UserSortField) {
                throw new InvalidArgumentException(sprintf(
                    'The list of users cannot be sorted by %s::%s.',
                    $key->field::class,
                    $key->field->name,
                ));
            }

            if ($key->field->needsEmail() && !$withEmail) {
                throw SortNotAllowed::by($key->field->value);
            }
        }

        $this->sort = $sort;
    }
}
