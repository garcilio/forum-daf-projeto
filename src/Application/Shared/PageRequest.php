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
 * PageRequest
 *
 * The page of a list a caller asks for: its number, counting from 1, and how many items it
 * holds. The size is capped, so no caller can ask for an unbounded page.
 *
 * @package App\Application\Shared
 */
final readonly class PageRequest
{
    public const int DEFAULT_SIZE = 20;
    public const int MAX_SIZE = 100;

    /**
     * @param int $number The number of the page, starting at 1.
     * @param int $size How many items a page holds, from 1 to {@see MAX_SIZE}.
     *
     * @throws InvalidArgumentException When the number or the size is out of range.
     */
    public function __construct(
        public int $number = 1,
        public int $size = self::DEFAULT_SIZE,
    ) {
        if ($number < 1) {
            throw new InvalidArgumentException(sprintf('The page number must be at least 1, %d given.', $number));
        }

        if ($size < 1 || $size > self::MAX_SIZE) {
            throw new InvalidArgumentException(
                sprintf('The page size must be between 1 and %d, %d given.', self::MAX_SIZE, $size),
            );
        }
    }

    /**
     * Returns how many items come before the first one of the page.
     *
     * @return int The offset of the page.
     */
    public function offset(): int
    {
        return ($this->number - 1) * $this->size;
    }
}
