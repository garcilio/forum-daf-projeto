<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Event;

use App\Application\DomainEventDispatcher;
use App\Domain\Identity\Event\UserRegistered;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\UserId;
use App\Domain\Shared\Event\DomainEvent;
use App\Domain\Shared\Event\EventGenerator;
use App\Infrastructure\Event\SymfonyDomainEventDispatcher;
use Mockery;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;

beforeEach(function () {
    $this->sfDispatcher = Mockery::mock(EventDispatcherInterface::class);
    $this->logger = Mockery::mock(LoggerInterface::class);

    $this->dispatcher = new SymfonyDomainEventDispatcher($this->sfDispatcher, $this->logger);
});

afterEach(fn () => Mockery::close());

function userRegisteredEvent(): DomainEvent
{
    return new UserRegistered(
        UserId::generate(),
        'John Doe',
        Email::fromString('john.doe@example.com'),
    );
}

/**
 * @return array<string, mixed>
 */
function expectedLogContext(DomainEvent $event): array
{
    return [
        'event' => $event::class,
        'event_id' => $event->eventId()->value(),
        'occurred_on' => $event->occurredOn()->format(DATE_ATOM),
        'payload' => unserialize(serialize($event)),
    ];
}

it('implements the application port', function () {
    expect($this->dispatcher)->toBeInstanceOf(DomainEventDispatcher::class);
});

it('logs a domain event and then dispatches it', function () {
    $event = userRegisteredEvent();

    $this->logger->shouldReceive('info')
        ->once()
        ->ordered()
        ->with('Dispatching domain event', expectedLogContext($event));
    $this->sfDispatcher->shouldReceive('dispatch')
        ->once()
        ->ordered()
        ->with($event);

    $this->dispatcher->dispatch($event);
});

it('logs and dispatches every event, in order', function () {
    $first = userRegisteredEvent();
    $second = userRegisteredEvent();

    $this->logger->shouldReceive('info')->once()->ordered()->with('Dispatching domain event', expectedLogContext($first));
    $this->sfDispatcher->shouldReceive('dispatch')->once()->ordered()->with($first);
    $this->logger->shouldReceive('info')->once()->ordered()->with('Dispatching domain event', expectedLogContext($second));
    $this->sfDispatcher->shouldReceive('dispatch')->once()->ordered()->with($second);

    $this->dispatcher->dispatch($first, $second);
});

it('does nothing when there are no events', function () {
    $this->logger->shouldNotReceive('info');
    $this->sfDispatcher->shouldNotReceive('dispatch');

    $this->dispatcher->dispatch();
});

it('logs the event even when a listener fails, and stops there', function () {
    $first = userRegisteredEvent();
    $second = userRegisteredEvent();

    $this->logger->shouldReceive('info')->once()->with('Dispatching domain event', expectedLogContext($first));
    $this->sfDispatcher->shouldReceive('dispatch')->once()->with($first)->andThrow(new RuntimeException('listener failed'));

    expect(fn () => $this->dispatcher->dispatch($first, $second))->toThrow(RuntimeException::class, 'listener failed');
});

it('logs and dispatches the events a generator releases, in order', function () {
    $first = userRegisteredEvent();
    $second = userRegisteredEvent();
    $generator = Mockery::mock(EventGenerator::class);
    $generator->shouldReceive('releaseEvents')->once()->andReturn([$first, $second]);

    $this->logger->shouldReceive('info')->once()->ordered()->with('Dispatching domain event', expectedLogContext($first));
    $this->sfDispatcher->shouldReceive('dispatch')->once()->ordered()->with($first);
    $this->logger->shouldReceive('info')->once()->ordered()->with('Dispatching domain event', expectedLogContext($second));
    $this->sfDispatcher->shouldReceive('dispatch')->once()->ordered()->with($second);

    $this->dispatcher->dispatchEventsFrom($generator);
});

it('dispatches the only event a generator released', function () {
    $event = userRegisteredEvent();
    $generator = Mockery::mock(EventGenerator::class);
    $generator->shouldReceive('releaseEvents')->once()->andReturn([$event]);

    $this->logger->shouldReceive('info')->once()->with('Dispatching domain event', expectedLogContext($event));
    $this->sfDispatcher->shouldReceive('dispatch')->once()->with($event);

    $this->dispatcher->dispatchEventsFrom($generator);
});

it('does nothing when a generator has no events to release', function () {
    $generator = Mockery::mock(EventGenerator::class);
    $generator->shouldReceive('releaseEvents')->once()->andReturn([]);

    $this->logger->shouldNotReceive('info');
    $this->sfDispatcher->shouldNotReceive('dispatch');

    $this->dispatcher->dispatchEventsFrom($generator);
});

it('does not hide the failure of a listener of a released event', function () {
    $event = userRegisteredEvent();
    $generator = Mockery::mock(EventGenerator::class);
    $generator->shouldReceive('releaseEvents')->once()->andReturn([$event]);

    $this->logger->shouldReceive('info')->once();
    $this->sfDispatcher->shouldReceive('dispatch')->once()->andThrow(new RuntimeException('listener failed'));

    expect(fn () => $this->dispatcher->dispatchEventsFrom($generator))
        ->toThrow(RuntimeException::class, 'listener failed');
});
