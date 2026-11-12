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

    public function dispatchEventsFrom(EventGenerator $eventGenerator): void;
}
