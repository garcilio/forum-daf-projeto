<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Functional\Infrastructure\Http\Api;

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
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

require_once __DIR__ . '/ApiTestHelpers.php';

uses(WebTestCase::class);

afterEach(fn () => Mockery::close());

function installQuestionReportHandler(
    KernelBrowser $browser,
    QuestionId $questionId,
    UserId $ownerId,
    UserId $reporterId,
    bool $shouldReport,
): void {
    $question = Mockery::mock(Question::class);
    $owner = Mockery::mock(User::class);
    $owner->shouldReceive('userId')->andReturn($ownerId);
    $question->shouldReceive('user')->andReturn($owner);

    $questions = Mockery::mock(QuestionRepository::class);
    $questions->shouldReceive('withQuestionId')
        ->with(Mockery::on(static fn (QuestionId $id): bool => $id->equalsTo($questionId)))
        ->andReturn($question);
    $users = Mockery::mock(UserRepository::class);
    if ($shouldReport) {
        $users->shouldReceive('withUserId')
            ->with(Mockery::on(static fn (UserId $id): bool => $id->equalsTo($reporterId)))
            ->andReturn(Mockery::mock(User::class));
    } else {
        $users->shouldNotReceive('withUserId');
    }
    $reports = Mockery::mock(QuestionReportRepository::class);
    if ($shouldReport) {
        $reports->shouldReceive('add')
            ->once()
            ->with(Mockery::on(static fn ($report): bool => $report->reason() === 'Spam'));
    } else {
        $reports->shouldNotReceive('add');
    }
    $transaction = Mockery::mock(Transaction::class);
    if ($shouldReport) {
        $transaction->shouldReceive('run')
            ->once()
            ->andReturnUsing(static fn (callable $operation): mixed => $operation());
    } else {
        $transaction->shouldNotReceive('run');
    }

    $browser->getContainer()->set(
        ReportQuestionHandler::class,
        new ReportQuestionHandler($questions, $users, $reports, $transaction),
    );
}

function reportQuestion(KernelBrowser $browser, string $questionId, string $token): void
{
    $browser->request(
        'POST',
        '/api/questions/' . $questionId . '/reports',
        server: [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
            'CONTENT_TYPE' => 'application/vnd.api+json',
        ],
        content: json_encode([
            'data' => [
                'type' => 'question-reports',
                'attributes' => ['reason' => 'Spam'],
            ],
        ], JSON_THROW_ON_ERROR),
    );
}

it('reports a question when the authenticated user is not its owner', function () {
    [$browser, $userId] = apiBrowser(static::createClient());
    $questionId = QuestionId::generate();
    installQuestionReportHandler(
        $browser,
        $questionId,
        UserId::generate(),
        UserId::fromString($userId),
        shouldReport: true,
    );
    $token = apiAccessToken($browser, 'forum:write');

    reportQuestion($browser, (string) $questionId, $token);

    expect($browser->getResponse()->getStatusCode())->toBe(204);
});

it('forbids the owner from reporting their own question', function () {
    [$browser, $userId] = apiBrowser(static::createClient());
    $questionId = QuestionId::generate();
    $ownerId = UserId::fromString($userId);
    installQuestionReportHandler($browser, $questionId, $ownerId, $ownerId, shouldReport: false);
    $token = apiAccessToken($browser, 'forum:write');

    reportQuestion($browser, (string) $questionId, $token);

    expect($browser->getResponse()->getStatusCode())->toBe(403);
});

it('requires the forum write scope to report a question', function () {
    [$browser, $userId] = apiBrowser(static::createClient());
    $questionId = QuestionId::generate();
    installQuestionReportHandler(
        $browser,
        $questionId,
        UserId::generate(),
        UserId::fromString($userId),
        shouldReport: false,
    );
    $token = apiAccessToken($browser, 'forum:read');

    reportQuestion($browser, (string) $questionId, $token);

    expect($browser->getResponse()->getStatusCode())->toBe(403);
});