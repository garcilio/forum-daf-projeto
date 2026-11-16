<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

use App\Domain\Identity\Event\UserPasswordChanged;
use App\Domain\Identity\User\UserId;
use App\Domain\Shared\Event\DomainEvent;

it('is a domain event', function () {
    $userId = UserId::generate();
    $event = new UserPasswordChanged($userId);

    expect($event)->toBeInstanceOf(DomainEvent::class)
        ->and($event->userId)->toBe($userId);
});

it('can be converted to json without any password', function () {
    $userId = UserId::generate();

    expect((new UserPasswordChanged($userId))->jsonSerialize())->toBe(['userId' => $userId]);
});
