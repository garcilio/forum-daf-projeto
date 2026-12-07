<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Application\Forum\RemoveQuestion;

use App\Application\Forum\RemoveQuestion\QuestionRemovalDenied;
use App\Application\Forum\RemoveQuestion\RemoveQuestionCommand;
use App\Application\Forum\RemoveQuestion\RemoveQuestionHandler;
use App\Application\Transaction;
use App\Domain\Forum\Question;
use App\Domain\Forum\Question\QuestionId;
use App\Domain\Forum\QuestionRepository;
use App\Domain\Identity\User;
use App\Domain\Identity\User\UserId;
use Mockery;

afterEach(fn () => Mockery::close());

function questionRemovalHandler(QuestionId $questionId, UserId $ownerId, bool $shouldRemove): RemoveQuestionHandler
{
    $question = Mockery::mock(Question::class);
    $owner = Mockery::mock(User::class);
    $owner->shouldReceive('userId')->andReturn($ownerId);
    $question->shouldReceive('user')->andReturn($owner);

    $questions = Mockery::mock(QuestionRepository::class);
    $questions->shouldReceive('withQuestionId')->with($questionId)->andReturn($question);
    if ($shouldRemove) {
        $questions->shouldReceive('remove')->once()->with($question);
    } else {
        $questions->shouldNotReceive('remove');
    }

    $transaction = Mockery::mock(Transaction::class);
    if ($shouldRemove) {
        $transaction->shouldReceive('run')
            ->once()
            ->andReturnUsing(static fn (callable $operation): mixed => $operation());
    } else {
        $transaction->shouldNotReceive('run');
    }

    return new RemoveQuestionHandler($questions, $transaction);
}

it('allows the question owner to remove it', function () {
    $questionId = QuestionId::generate();
    $ownerId = UserId::generate();
    $handler = questionRemovalHandler($questionId, $ownerId, shouldRemove: true);

    $handler(new RemoveQuestionCommand($questionId, $ownerId, isAdmin: false));
});

it('does not allow another user to remove the question', function () {
    $questionId = QuestionId::generate();
    $ownerId = UserId::generate();
    $handler = questionRemovalHandler($questionId, $ownerId, shouldRemove: false);

    expect(fn () => $handler(new RemoveQuestionCommand($questionId, UserId::generate(), isAdmin: false)))
        ->toThrow(QuestionRemovalDenied::class);
});

it('allows an administrator to remove another user question', function () {
    $questionId = QuestionId::generate();
    $ownerId = UserId::generate();
    $handler = questionRemovalHandler($questionId, $ownerId, shouldRemove: true);

    $handler(new RemoveQuestionCommand($questionId, UserId::generate(), isAdmin: true));
});