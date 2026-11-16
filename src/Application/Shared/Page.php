<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Shared;

use InvalidArgumentException;

/**
 * Page
 *
 * One page of a list that grows with the users or the content. As a {@see ResultSet}, its
 * `count()` is the number of items the page holds; the size of the whole list is `total()`.
 *
 * @template-covariant T
 * @extends ResultSet<T>
 *
 * @package App\Application\Shared
 */
final readonly class Page extends ResultSet
{
    /**
     * @param iterable<T> $items The items of the page.
     * @param Pagination $pagination Where the page sits in the whole list.
     *
     * @throws InvalidArgumentException When the page holds more items than its size.
     */
    public function __construct(iterable $items, private Pagination $pagination)
    {
        parent::__construct($items);

        if ($this->count() > $pagination->size) {
            throw new InvalidArgumentException(
                sprintf('A page of %d items cannot hold %d.', $pagination->size, $this->count()),
            );
        }
    }

    /**
     * Returns where the page sits in the whole list.
     *
     * @return Pagination The pagination.
     */
    public function pagination(): Pagination
    {
        return $this->pagination;
    }

    /**
     * Returns how many items the whole list has.
     *
     * @return int The total, not just the items of this page.
     */
    public function total(): int
    {
        return $this->pagination->total;
    }

    /**
     * Applies a function to every item.
     *
     * @template U
     *
     * @param callable(T): U $mapper Turns an item into another.
     *
     * @return Page<U> A new page with the results, in the same pagination.
     */
    public function map(callable $mapper): Page
    {
        return new Page(array_map($mapper, $this->items()), $this->pagination);
    }
}
