<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application;

use App\Domain\Shared\Event\DomainEvent;
use App\Domain\Shared\Event\EventGenerator;

/**
 * DomainEventDispatcher
 *
 * @package App\Application
 */
interface DomainEventDispatcher
{
    /**
     * Dispatches the given domain events, in order.
     *
     * Listener failures are not swallowed: the exception propagates and the
     * remaining events are not dispatched.
     *
     * @param DomainEvent ...$events The domain events to dispatch.
     */
    public function dispatch(DomainEvent ...$events): void;

    /**
     * Dispatches all domain events produced by the given event generator.
     *
     * The generator is expected to provide the events that should be emitted for
     * the completed operation. Dispatching errors are not suppressed and will
     * propagate to the caller.
     *
     * @param EventGenerator $eventGenerator The source of domain events to dispatch.
     */
    public function dispatchEventsFrom(EventGenerator $eventGenerator): void;
}
