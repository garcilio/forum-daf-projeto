<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Domain\Shared\Event;

use App\Domain\Shared\AggregateIdentifier;
use App\Domain\Shared\AggregateIdentifierMethods;

/**
 * EventId
 *
 * @package App\Domain\Shared\Event
 */
final readonly class EventId implements AggregateIdentifier
{
    use AggregateIdentifierMethods;
}
