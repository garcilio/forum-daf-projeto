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
 * Pagination
 *
 * Where a {@see Page} sits in the whole list: the page number and size that were asked for,
 * and how many items the whole list has.
 *
 * @package App\Application\Shared
 */
final readonly class Pagination
{
    /**
     * @param int $number The number of the page, starting at 1.
     * @param int $size How many items a full page holds.
     * @param int $total How many items the whole list has.
     *
     * @throws InvalidArgumentException When the number or the size is lower than 1, or the total is negative.
     */
    public function __construct(
        public int $number,
        public int $size,
        public int $total,
    ) {
        if ($number < 1 || $size < 1 || $total < 0) {
            throw new InvalidArgumentException(sprintf(
                'A pagination needs a page number and size of at least 1 and a total of at least 0, %d, %d and %d given.',
                $number,
                $size,
                $total,
            ));
        }
    }

    /**
     * Creates the pagination of the page that was asked for.
     *
     * @param PageRequest $request The page that was asked for.
     * @param int $total How many items the whole list has.
     *
     * @return self The pagination.
     */
    public static function of(PageRequest $request, int $total): self
    {
        return new self($request->number, $request->size, $total);
    }

    /**
     * Returns how many pages the whole list has.
     *
     * @return int The number of pages, 0 when the list is empty.
     */
    public function pages(): int
    {
        return (int) ceil($this->total / $this->size);
    }

    /**
     * Returns the number of the first page.
     *
     * @return int Always 1, also when the list is empty.
     */
    public function first(): int
    {
        return 1;
    }

    /**
     * Returns the number of the last page.
     *
     * @return int The number of the last page, 1 when the list is empty.
     */
    public function last(): int
    {
        return max(1, $this->pages());
    }

    /**
     * Returns the number of the page before this one.
     *
     * @return int|null The page number, or null on the first page. A page beyond the end
     *                  points back to the last page.
     */
    public function previous(): ?int
    {
        return $this->number > 1 ? min($this->number - 1, $this->last()) : null;
    }

    /**
     * Returns the number of the page after this one.
     *
     * @return int|null The page number, or null when there is no page after this one.
     */
    public function next(): ?int
    {
        return $this->number < $this->pages() ? $this->number + 1 : null;
    }
}
