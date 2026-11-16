<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Shared;

use BackedEnum;

/**
 * SortKey
 *
 * One thing a list is sorted by: a field and the direction. The fields a list can be sorted
 * by are an enum of the list's own, so no caller can sort by what the list does not offer.
 *
 * @package App\Application\Shared
 */
final readonly class SortKey
{
    /**
     * @param BackedEnum $field The field to sort by, a case of the enum of the fields of the list.
     * @param SortDirection $direction The direction to sort in.
     */
    public function __construct(
        public BackedEnum $field,
        public SortDirection $direction = SortDirection::Ascending,
    ) {
    }
}
