<?php
/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Tests\Unit\Domain\Identity\Event;

use App\Domain\Identity\Event\UserPromoted;
use App\Domain\Identity\User\UserId;
use App\Domain\Shared\Event\DomainEvent;

it('is a domain event', function () {
    $userId = UserId::generate();
    $event = new UserPromoted($userId);
    expect($event)->toBeInstanceOf(DomainEvent::class)
        ->and($event->userId)->toBe($userId);
});

it('can be converted to json', function () {
    $userId = UserId::generate();
    $event = new UserPromoted($userId);
    expect($event->jsonSerialize())->toBe([
        'userId' => $userId,
    ]);
});
