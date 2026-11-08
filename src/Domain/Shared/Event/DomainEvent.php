<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Domain\Shared\Event;

use DateTimeImmutable;
use JsonSerializable;

/**
 * DomainEvent
 *
 * @package App\Domain\Shared\Event
 */
interface DomainEvent extends JsonSerializable
{

    /**
     * Returns the event identifier.
     *
     * @return EventId The event identifier.
     */
    public function eventId(): EventId;

    /**
     * Returns the immutable date and time at which this event occurred.
     *
     * @return DateTimeImmutable The occurrence timestamp.
     */
    public function occurredOn(): DateTimeImmutable;
}
