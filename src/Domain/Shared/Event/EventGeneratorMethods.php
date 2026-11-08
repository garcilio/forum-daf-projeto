<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Domain\Shared\Event;


/**
 * EventGeneratorMethods
 *
 * @package App\Domain\Shared\Event
 */
trait EventGeneratorMethods
{
    /** @var array<DomainEvent> */
    private array $recordedEvents = [];

    /**
     * @inheritDoc
     */
    public function recordThat(DomainEvent $occurredEvent): void
    {
        $this->recordedEvents[] = $occurredEvent;
    }

    /**
     * @inheritDoc
     */
    public function releaseEvents(): array
    {
        $events = $this->recordedEvents;
        $this->recordedEvents = [];
        return $events;
    }
}
