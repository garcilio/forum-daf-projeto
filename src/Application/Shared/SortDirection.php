<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Shared;

/**
 * SortDirection
 *
 * @package App\Application\Shared
 */
enum SortDirection: string
{
    case Ascending = 'asc';
    case Descending = 'desc';
}
