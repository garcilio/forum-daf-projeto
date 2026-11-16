<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Event;

use App\Application\DomainEventDispatcher;
use App\Domain\Shared\Event\DomainEvent;
use App\Domain\Shared\Event\EventGenerator;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerInterface;

/**
 * SymfonyDomainEventDispatcher
 *
 * @package App\Infrastructure\Event
 */
final readonly class SymfonyDomainEventDispatcher implements DomainEventDispatcher
{
    public function __construct(
        private EventDispatcherInterface $dispatcher,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @inheritDoc
     */
    public function dispatch(DomainEvent ...$events): void
    {
        foreach ($events as $event) {
            $this->logger->info('Dispatching domain event', [
                'event' => $event::class,
                'event_id' => $event->eventId()->value(),
                'occurred_on' => $event->occurredOn()->format(DATE_ATOM),
                'payload' => unserialize(serialize($event))
            ]);
            $this->dispatcher->dispatch($event);
        }
    }

    /**
     * Dispatches all domain events released by the given event generator.
     *
     * @param EventGenerator $eventGenerator Source that records and releases pending domain events.
     */
    public function dispatchEventsFrom(EventGenerator $eventGenerator) : void{
        $this->dispatch(...$eventGenerator->releaseEvents());
    }
}
