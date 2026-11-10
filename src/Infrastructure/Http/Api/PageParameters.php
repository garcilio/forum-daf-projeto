<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Api;

use App\Application\Shared\PageRequest;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * PageParameters
 *
 * The `page[number]` and `page[size]` query parameters of a JSON:API list. The size is
 * capped, so no caller can ask for an unbounded page.
 *
 * @package App\Infrastructure\Http\Api
 */
final readonly class PageParameters
{
    /**
     * @param int $number The number of the page, starting at 1.
     * @param int $size How many items a page holds.
     */
    public function __construct(
        #[Assert\Positive]
        public int $number = 1,
        #[Assert\Range(min: 1, max: PageRequest::MAX_SIZE)]
        public int $size = PageRequest::DEFAULT_SIZE,
    ) {
    }

    /**
     * Returns the page the parameters ask for.
     *
     * @return PageRequest The page request.
     */
    public function toRequest(): PageRequest
    {
        return new PageRequest($this->number, $this->size);
    }
}
