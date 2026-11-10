<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Shared;

use ArrayIterator;
use Countable;
use IteratorAggregate;

/**
 * ResultSet
 *
 * What a query that lists answers with: an immutable list of items. It is for lists that
 * stay small by nature, like the statuses of a topic. A list that grows with the users or the
 * content answers with a {@see Page}.
 *
 * `count()` is always the number of items the set holds.
 *
 * @template-covariant T
 * @implements IteratorAggregate<int, T>
 *
 * @package App\Application\Shared
 */
readonly class ResultSet implements IteratorAggregate, Countable
{
    /** @var list<T> */
    private array $items;

    /**
     * @param iterable<T> $items The items of the set.
     */
    public function __construct(iterable $items)
    {
        // The keys of the iterable mean nothing here, and repeated ones must not swallow items.
        $this->items = is_array($items) ? array_values($items) : iterator_to_array($items, false);
    }

    /**
     * Returns the items of the set.
     *
     * @return list<T> The items.
     */
    public function items(): array
    {
        return $this->items;
    }

    /**
     * @inheritDoc
     *
     * @return ArrayIterator<int, T>
     */
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->items);
    }

    /**
     * @inheritDoc
     */
    public function count(): int
    {
        return count($this->items);
    }

    /**
     * Applies a function to every item.
     *
     * @template U
     *
     * @param callable(T): U $mapper Turns an item into another.
     *
     * @return ResultSet<U> A new set with the results, in the same order.
     */
    public function map(callable $mapper): ResultSet
    {
        return new ResultSet(array_map($mapper, $this->items));
    }
}
