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

/**
 * AbstractDomainEvent
 *
 * @package App\Domain\Shared\Event
 */
abstract readonly class AbstractDomainEvent implements DomainEvent
{
    private EventId $eventId;
    private DateTimeImmutable $occurredOn;

    public function __construct()
    {
        $this->eventId = EventId::generate();
        $this->occurredOn = new DateTimeImmutable();
    }

    /**
     * @inheritDoc
     */
    public function occurredOn(): DateTimeImmutable
    {
        return $this->occurredOn;
    }

    /**
     * @inheritDoc
     */
    public function eventId(): EventId
    {
        return $this->eventId;
    }
}
