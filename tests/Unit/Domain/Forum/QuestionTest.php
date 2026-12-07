<?php
/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Tests\Unit\Domain\Forum;

use App\Domain\Forum\Event\Question\QuestionPosted;
use App\Domain\Forum\Question;
use App\Domain\Forum\Question\QuestionId;
use App\Domain\Forum\Question\VoteIntention;
use App\Domain\Identity\User;
use App\Domain\Shared\Event\EventGenerator;

it('is created form a post factory method', function () {
    $user = \Mockery::mock(User::class);
    $user->shouldReceive('userId')->once()->andReturn(User\UserId::generate());

    $title = 'I have a question.';
    $body = 'Do you have an answer?';
    $question = Question::createFromPost(
        $user,
        $title,
        $body
    );

    expect($question->title())->toBe($title)
        ->and($question->body())->toBe($body)
        ->and($question->user())->toBe($user)
        ->and($question->questionId())->toBeInstanceOf(QuestionId::class)
    ;
});

it('has a post date/time', function () {
    $now = new \DateTimeImmutable('now');

    $user = \Mockery::mock(User::class);
    $user->shouldReceive('userId')->once()->andReturn(User\UserId::generate());

    $title = 'I have a question.';
    $body = 'Do you have an answer?';
    $question = Question::createFromPost(
        $user,
        $title,
        $body
    );

    expect($question->createdAt())->toBeInstanceOf(\DateTimeImmutable::class)
        ->and($question->createdAt() >= $now)->toBeTrue();
});

it('updates the vote count for upvotes and downvotes', function () {
    $user = \Mockery::mock(User::class);
    $user->shouldReceive('userId')->andReturn(User\UserId::generate());
    $question = Question::createFromPost($user, 'Title', 'Body');

    expect($question->voteCount())->toBe(0);

    $question->addVote(VoteIntention::Up);
    $question->addVote(VoteIntention::Up);
    $question->addVote(VoteIntention::Down);

    expect($question->voteCount())->toBe(1);
});

it('generates events', function () {
    $user = \Mockery::mock(User::class);
    $user->shouldReceive('userId')->once()->andReturn(User\UserId::generate());
    $title = 'I have a question.';
    $body = 'Do you have an answer?';
    $question = Question::createFromPost(
        $user,
        $title,
        $body
    );

    $events = $question->releaseEvents();

    expect($question)->toBeInstanceOf(EventGenerator::class)
        ->and($events)->toHaveCount(1)
        ->and($events[0])->toBeInstanceOf(QuestionPosted::class);
});
