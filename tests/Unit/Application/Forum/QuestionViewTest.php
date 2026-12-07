<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Application\Forum;

use App\Application\Forum\QuestionView;
use App\Application\Identity\UserView;
use App\Domain\Forum\Question;
use App\Domain\Forum\Question\QuestionId;
use App\Domain\Identity\User;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\UserId;
use DateTimeImmutable;
use JsonSerializable;
use Mockery;

afterEach(function () {
    Mockery::close();
});

arch('it is immutable')
    ->expect(QuestionView::class)
    ->toBeFinal()
    ->toBeReadonly();

it('shows the question data', function () {
    $questionId = QuestionId::fromString('0192f0c0-0000-7000-8000-000000000001');
    $userId = UserId::fromString('0192f0c0-0000-7000-8000-000000000002');
    $email = Email::fromString('john.doe@example.com');
    $createdAt = new DateTimeImmutable('2026-11-12T13:19:33+00:00');

    $user = Mockery::mock(User::class);
    $user->shouldReceive('userId')->once()->andReturn($userId);
    $user->shouldReceive('name')->once()->andReturn('John Doe');
    $user->shouldReceive('email')->once()->andReturn($email);
    $user->shouldReceive('isAdmin')->once()->andReturn(false);
    $user->shouldReceive('isBanned')->once()->andReturn(false);

    $question = Mockery::mock(Question::class);
    $question->shouldReceive('questionId')->once()->andReturn($questionId);
    $question->shouldReceive('title')->once()->andReturn('I have a question.');
    $question->shouldReceive('body')->once()->andReturn('Do you have an answer?');
    $question->shouldReceive('user')->once()->andReturn($user);
    $question->shouldReceive('createdAt')->once()->andReturn($createdAt);
    $question->shouldReceive('voteCount')->once()->andReturn(2);

    $view = QuestionView::fromQuestion($question);

    expect($view->questionId)->toBe($questionId)
        ->and($view->title)->toBe('I have a question.')
        ->and($view->body)->toBe('Do you have an answer?')
        ->and($view->user)->toBeInstanceOf(UserView::class)
        ->and($view->user->id)->toBe($userId)
        ->and($view->user->name)->toBe('John Doe')
        ->and($view->user->email)->toBe($email)
        ->and($view->createdAt)->toBe('2026-11-12T13:19:33+00:00')
        ->and($view->voteCount)->toBe(2);
});

it('formats the creation date as W3C', function () {
    $user = Mockery::mock(User::class);
    $user->shouldReceive('userId')->andReturn(UserId::generate());
    $user->shouldReceive('name')->andReturn('John Doe');
    $user->shouldReceive('email')->andReturn(Email::fromString('john.doe@example.com'));
    $user->shouldReceive('isAdmin')->andReturn(false);
    $user->shouldReceive('isBanned')->andReturn(false);

    $question = Mockery::mock(Question::class);
    $question->shouldReceive('questionId')->andReturn(QuestionId::generate());
    $question->shouldReceive('title')->andReturn('Title');
    $question->shouldReceive('body')->andReturn('Body');
    $question->shouldReceive('user')->andReturn($user);
    $question->shouldReceive('createdAt')->once()->andReturn(new DateTimeImmutable('2026-01-02 03:04:05', new \DateTimeZone('Europe/Lisbon')));
    $question->shouldReceive('voteCount')->once()->andReturn(0);

    expect(QuestionView::fromQuestion($question)->createdAt)->toBe('2026-01-02T03:04:05+00:00');
});

it('can be converted to JSON', function () {
    $view = new QuestionView(
        QuestionId::fromString('0192f0c0-0000-7000-8000-000000000001'),
        'I have a question.',
        'Do you have an answer?',
        new UserView(
            UserId::fromString('0192f0c0-0000-7000-8000-000000000002'),
            'John Doe',
            Email::fromString('john.doe@example.com'),
        ),
        '2026-11-12T13:19:33+00:00',
        0,
    );

    expect($view)->toBeInstanceOf(JsonSerializable::class)
        ->and(json_encode($view))->toBe(
            '{"questionId":"0192f0c0-0000-7000-8000-000000000001",'
            . '"title":"I have a question.",'
            . '"body":"Do you have an answer?",'
            . '"user":{"id":"0192f0c0-0000-7000-8000-000000000002","name":"John Doe","email":"john.doe@example.com"},'
            . '"createdAt":"2026-11-12T13:19:33+00:00",'
            . '"voteCount":0}',
        );
});

it('serializes a missing creation date as null', function () {
    $view = new QuestionView(
        QuestionId::generate(),
        'Title',
        'Body',
        new UserView(UserId::generate(), 'John Doe', Email::fromString('john.doe@example.com')),
        null,
    );

    expect($view->jsonSerialize()['createdAt'])->toBeNull();
});
