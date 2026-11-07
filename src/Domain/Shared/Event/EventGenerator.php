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
 * EventGenerator
 *
 * @package App\Domain\Shared\Event
 */
interface EventGenerator
{

    /**
     * Records a domain event that has occurred so it can be handled or dispatched later.
     *
     * @param DomainEvent $occurredEvent The domain event to record.
     */
    public function recordThat(DomainEvent $occurredEvent): void;

    /**
     * Releases the recorded events and clears them from the current instance.
     *
     * @return array<DomainEvent> The released events.
     */
    public function releaseEvents(): array;
}
