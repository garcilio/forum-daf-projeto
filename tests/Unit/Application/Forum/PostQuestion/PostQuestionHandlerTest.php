<?php
/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Tests\Unit\Application\Forum\PostQuestion;

use App\Application\DomainEventDispatcher;
use App\Application\Forum\PostQuestion\PostQuestionCommand;
use App\Application\Forum\PostQuestion\PostQuestionHandler;
use App\Application\Forum\QuestionView;
use App\Application\Transaction;
use App\Domain\Forum\Question;
use App\Domain\Forum\QuestionRepository;
use App\Domain\Identity\User;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\UserId;
use App\Domain\Identity\UserRepository;

beforeEach(function () {
    $this->userId = UserId::generate();
    $this->users = \Mockery::mock(UserRepository::class);

    $this->user = \Mockery::mock(User::class);
    $this->user->shouldReceive('userId')
        ->andReturn($this->userId);
    $this->user->shouldReceive('name')
        ->andReturn('John Doe');
    $this->user->shouldReceive('email')
        ->andReturn(Email::fromString('john.doe@example.com'));
    $this->user->shouldReceive('isAdmin')
        ->andReturn(false);
    $this->user->shouldReceive('isBanned')
        ->andReturn(false);

    $this->users->shouldReceive('findById')
        ->with($this->userId)
        ->andReturn($this->user);

    $this->questions = \Mockery::mock(QuestionRepository::class);
    $this->questions->shouldReceive('add')
        ->with(\Mockery::type(Question::class))
        ->andReturnArg(0);

    $this->transaction = \Mockery::mock(Transaction::class);
    $this->transaction->shouldReceive('run')
        ->andReturnUsing(fn (callable $operation) => $operation());

    $this->eventDispatcher = \Mockery::mock(DomainEventDispatcher::class);
    $this->eventDispatcher->shouldReceive('dispatchEventsFrom')
        ->with(\Mockery::type(Question::class));

});

it('creates a question', function () {

    $handler = new PostQuestionHandler($this->users, $this->questions, $this->transaction, $this->eventDispatcher);
    $command = new PostQuestionCommand('title', 'content', $this->userId);

    $view = $handler($command);

    expect($view)->toBeInstanceOf(QuestionView::class)
        ->and($view->title)->toBe('title')
        ->and($view->body)->toBe('content')
        ->and($view->user->id)->toBe($this->userId)
        ->and($view->user->name)->toBe('John Doe');
    $this->users->shouldHaveReceived('findById')->once();
});

it('adds posted question to a question repository', function () {
    $handler = new PostQuestionHandler($this->users, $this->questions, $this->transaction, $this->eventDispatcher);
    $command = new PostQuestionCommand('title', 'content', $this->userId);

    $handler($command);
    $this->questions->shouldHaveReceived('add')->once();
});

it('executes the question creation inside a transaction run', function () {
    $handler = new PostQuestionHandler($this->users, $this->questions, $this->transaction, $this->eventDispatcher);
    $command = new PostQuestionCommand('title', 'content', $this->userId);

    $handler($command);

    $this->transaction->shouldHaveReceived('run')
        ->once();
});

it('will dispatch all recorded events on question entity', function () {
    $handler = new PostQuestionHandler($this->users, $this->questions, $this->transaction, $this->eventDispatcher);
    $command = new PostQuestionCommand('title', 'content', $this->userId);

    $handler($command);

    $this->eventDispatcher->shouldHaveReceived('dispatchEventsFrom')->once();
});
