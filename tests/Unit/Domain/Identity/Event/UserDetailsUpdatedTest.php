<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Identity\Event;

use App\Domain\Identity\Event\UserDetailsUpdated;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\UserId;
use App\Domain\Shared\Event\AbstractDomainEvent;
use App\Domain\Shared\Event\EventId;
use DateTimeImmutable;
use JsonSerializable;

it('holds information of a user details update', function () {
    $userId = UserId::generate();
    $name = 'Jane Doe';
    $email = Email::fromString('jane.doe@example.com');
    $event = new UserDetailsUpdated($userId, $name, $email);

    expect($event)->toBeInstanceOf(AbstractDomainEvent::class)
        ->and($event->eventId())->toBeInstanceOf(EventId::class)
        ->and($event->userId())->toBe($userId)
        ->and($event->name())->toBe($name)
        ->and($event->email())->toBe($email)
        ->and($event->occurredOn())->toBeInstanceOf(DateTimeImmutable::class);
});

it('can be converted to JSON', function () {
    $userId = UserId::generate();
    $name = 'Jane Doe';
    $email = Email::fromString('jane.doe@example.com');
    $event = new UserDetailsUpdated($userId, $name, $email);

    expect($event)->toBeInstanceOf(JsonSerializable::class)
        ->and($event->jsonSerialize())->toBe([
            'userId' => $userId,
            'name' => $name,
            'email' => $email,
        ]);
});
