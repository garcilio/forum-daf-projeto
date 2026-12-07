<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Application\Forum\VoteQuestion;

use App\Application\Forum\VoteQuestion\QuestionAlreadyVoted;
use App\Application\Forum\VoteQuestion\QuestionVoteDenied;
use App\Application\Forum\VoteQuestion\VoteQuestionCommand;
use App\Application\Forum\VoteQuestion\VoteQuestionHandler;
use App\Application\Transaction;
use App\Domain\Forum\Question;
use App\Domain\Forum\Question\QuestionId;
use App\Domain\Forum\Question\VoteIntention;
use App\Domain\Forum\QuestionVoteRepository;
use App\Domain\Forum\QuestionRepository;
use App\Domain\Identity\User;
use App\Domain\Identity\User\UserId;
use App\Domain\Identity\UserRepository;
use Mockery;

afterEach(fn () => Mockery::close());

it('allows a user other than the question owner to vote once', function () {
    $questionId = QuestionId::generate();
    $ownerId = UserId::generate();
    $voterId = UserId::generate();
    $owner = Mockery::mock(User::class);
    $owner->shouldReceive('userId')->andReturn($ownerId);
    $question = Mockery::mock(Question::class);
    $question->shouldReceive('user')->andReturn($owner);
    $question->shouldReceive('addVote')->with(VoteIntention::Up)->once();
    $voter = Mockery::mock(User::class);

    $questions = Mockery::mock(QuestionRepository::class);
    $questions->shouldReceive('withQuestionId')->with($questionId)->andReturn($question);
    $users = Mockery::mock(UserRepository::class);
    $users->shouldReceive('withUserId')->with($voterId)->andReturn($voter);
    $votes = Mockery::mock(QuestionVoteRepository::class);
    $votes->shouldReceive('hasVote')->with($question, $voter)->andReturnFalse();
    $votes->shouldReceive('add')
        ->once()
        ->with(Mockery::on(static fn ($vote): bool => $vote->intention() === VoteIntention::Up));
    $transaction = Mockery::mock(Transaction::class);
    $transaction->shouldReceive('run')
        ->once()
        ->andReturnUsing(static fn (callable $operation): mixed => $operation());

    $handler = new VoteQuestionHandler($questions, $users, $votes, $transaction);
    $handler(new VoteQuestionCommand($questionId, $voterId, VoteIntention::Up));
});

it('does not allow the question owner to vote on their own question', function () {
    $questionId = QuestionId::generate();
    $ownerId = UserId::generate();
    $owner = Mockery::mock(User::class);
    $owner->shouldReceive('userId')->andReturn($ownerId);
    $question = Mockery::mock(Question::class);
    $question->shouldReceive('user')->andReturn($owner);
    $questions = Mockery::mock(QuestionRepository::class);
    $questions->shouldReceive('withQuestionId')->with($questionId)->andReturn($question);
    $users = Mockery::mock(UserRepository::class);
    $users->shouldNotReceive('withUserId');
    $votes = Mockery::mock(QuestionVoteRepository::class);
    $votes->shouldNotReceive('hasVote');
    $votes->shouldNotReceive('add');
    $transaction = Mockery::mock(Transaction::class);
    $transaction->shouldNotReceive('run');

    $handler = new VoteQuestionHandler($questions, $users, $votes, $transaction);

    expect(fn () => $handler(new VoteQuestionCommand($questionId, $ownerId, VoteIntention::Up)))
        ->toThrow(QuestionVoteDenied::class);
});

it('does not allow a user to vote twice on the same question', function () {
    $questionId = QuestionId::generate();
    $ownerId = UserId::generate();
    $voterId = UserId::generate();
    $owner = Mockery::mock(User::class);
    $owner->shouldReceive('userId')->andReturn($ownerId);
    $question = Mockery::mock(Question::class);
    $question->shouldReceive('user')->andReturn($owner);
    $question->shouldNotReceive('addVote');
    $voter = Mockery::mock(User::class);
    $questions = Mockery::mock(QuestionRepository::class);
    $questions->shouldReceive('withQuestionId')->with($questionId)->andReturn($question);
    $users = Mockery::mock(UserRepository::class);
    $users->shouldReceive('withUserId')->with($voterId)->andReturn($voter);
    $votes = Mockery::mock(QuestionVoteRepository::class);
    $votes->shouldReceive('hasVote')->with($question, $voter)->andReturnTrue();
    $votes->shouldNotReceive('add');
    $transaction = Mockery::mock(Transaction::class);
    $transaction->shouldNotReceive('run');

    $handler = new VoteQuestionHandler($questions, $users, $votes, $transaction);

    expect(fn () => $handler(new VoteQuestionCommand($questionId, $voterId, VoteIntention::Down)))
        ->toThrow(QuestionAlreadyVoted::class);
});