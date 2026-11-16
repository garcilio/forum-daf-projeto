<?php
/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Tests\Unit\Domain\Forum\Event\Question;

use App\Domain\Forum\Event\Question\QuestionPosted;
use App\Domain\Forum\Question\QuestionId;
use App\Domain\Identity\User\UserId;
use App\Domain\Shared\Event\DomainEvent;
use JsonSerializable;

it('is a domain event', function () {
    $questionId = QuestionId::generate();
    $userId = UserId::generate();
    $title = 'Title given';
    $body = 'Some body...';
    $event = new QuestionPosted(
        $questionId,
        $userId,
        $title,
        $body
    );

    expect($event)->toBeInstanceOf(DomainEvent::class)
        ->and($event->occurredOn())->toBeInstanceOf(\DateTimeImmutable::class)
        ->and($event->questionId)->toBe($questionId)
        ->and($event->userId)->toBe($userId)
        ->and($event->title)->toBe($title)
        ->and($event->body)->toBe($body)
    ;
});


it('can be serialized as JSON', function () {
    $questionId = QuestionId::generate();
    $userId = UserId::generate();
    $title = 'Title given';
    $body = 'Some body...';
    $event = new QuestionPosted(
        $questionId,
        $userId,
        $title,
        $body
    );

    expect($event)->toBeInstanceOf(JsonSerializable::class)
    ->and($event->jsonSerialize())->toBe([
        'questionId' => $questionId,
        'userId' => $userId,
        'title' => $title,
        'body' => $body,
    ]);
});
