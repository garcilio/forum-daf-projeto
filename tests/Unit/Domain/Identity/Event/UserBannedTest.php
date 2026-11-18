<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Identity\Event;

use App\Domain\Identity\Event\UserBanned;
use App\Domain\Identity\User\UserId;
use App\Domain\Shared\Event\AbstractDomainEvent;
use App\Domain\Shared\Event\DomainEvent;
use App\Domain\Shared\Event\EventId;
use DateTimeImmutable;
use JsonSerializable;

arch('it is immutable')
    ->expect(UserBanned::class)
    ->toBeFinal()
    ->toBeReadonly();

it('is a domain event', function () {
    $event = new UserBanned(UserId::generate(), 'Spam');

    expect($event)->toBeInstanceOf(DomainEvent::class)
        ->and($event)->toBeInstanceOf(AbstractDomainEvent::class)
        ->and($event->eventId())->toBeInstanceOf(EventId::class);
});

it('holds the user that was banned and the reason', function () {
    $userId = UserId::generate();
    $event = new UserBanned($userId, 'Spam');

    expect($event->userId)->toBe($userId)
        ->and($event->reason)->toBe('Spam');
});

it('occurs when it is created', function () {
    $before = new DateTimeImmutable();
    $event = new UserBanned(UserId::generate(), 'Spam');
    $after = new DateTimeImmutable();

    expect($event->occurredOn())->toBeInstanceOf(DateTimeImmutable::class)
        ->and($event->occurredOn() >= $before)->toBeTrue()
        ->and($event->occurredOn() <= $after)->toBeTrue();
});

it('has an identity of its own', function () {
    $userId = UserId::generate();

    $first = new UserBanned($userId, 'Spam');
    $second = new UserBanned($userId, 'Spam');

    expect($first->eventId()->equalsTo($second->eventId()))->toBeFalse();
});

it('can be converted to json with the user and the reason', function () {
    $userId = UserId::generate();
    $event = new UserBanned($userId, 'Spam');

    expect($event)->toBeInstanceOf(JsonSerializable::class)
        ->and($event->jsonSerialize())->toBe([
            'userId' => $userId,
            'reason' => 'Spam',
        ]);
});
