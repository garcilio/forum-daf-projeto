<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Application\Forum\ReportQuestion;

use App\Application\Forum\ReportQuestion\QuestionReportDenied;
use App\Application\Forum\ReportQuestion\ReportQuestionCommand;
use App\Application\Forum\ReportQuestion\ReportQuestionHandler;
use App\Application\Transaction;
use App\Domain\Forum\Question;
use App\Domain\Forum\Question\QuestionId;
use App\Domain\Forum\QuestionReportRepository;
use App\Domain\Forum\QuestionRepository;
use App\Domain\Identity\User;
use App\Domain\Identity\User\UserId;
use App\Domain\Identity\UserRepository;
use Mockery;

afterEach(fn () => Mockery::close());

it('allows a user other than the question owner to report a question', function () {
    $questionId = QuestionId::generate();
    $ownerId = UserId::generate();
    $reporterId = UserId::generate();
    $owner = Mockery::mock(User::class);
    $owner->shouldReceive('userId')->andReturn($ownerId);
    $question = Mockery::mock(Question::class);
    $question->shouldReceive('user')->andReturn($owner);
    $reporter = Mockery::mock(User::class);

    $questions = Mockery::mock(QuestionRepository::class);
    $questions->shouldReceive('withQuestionId')->with($questionId)->andReturn($question);
    $users = Mockery::mock(UserRepository::class);
    $users->shouldReceive('withUserId')->with($reporterId)->andReturn($reporter);
    $reports = Mockery::mock(QuestionReportRepository::class);
    $reports->shouldReceive('add')
        ->once()
        ->with(Mockery::on(static fn ($report): bool => $report->reason() === 'Spam'));
    $transaction = Mockery::mock(Transaction::class);
    $transaction->shouldReceive('run')
        ->once()
        ->andReturnUsing(static fn (callable $operation): mixed => $operation());

    $handler = new ReportQuestionHandler($questions, $users, $reports, $transaction);
    $handler(new ReportQuestionCommand($questionId, $reporterId, 'Spam'));
});

it('does not allow the question owner to report their own question', function () {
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
    $reports = Mockery::mock(QuestionReportRepository::class);
    $reports->shouldNotReceive('add');
    $transaction = Mockery::mock(Transaction::class);
    $transaction->shouldNotReceive('run');

    $handler = new ReportQuestionHandler($questions, $users, $reports, $transaction);

    expect(fn () => $handler(new ReportQuestionCommand($questionId, $ownerId, 'Spam')))
        ->toThrow(QuestionReportDenied::class);
});