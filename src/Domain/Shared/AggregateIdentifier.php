<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Domain\Shared;

use JsonSerializable;
use Stringable;

/**
 * AggregateIdentifier
 *
 * @package App\Domain\Shared
 */
interface AggregateIdentifier extends Stringable, JsonSerializable, Equatable
{
}
