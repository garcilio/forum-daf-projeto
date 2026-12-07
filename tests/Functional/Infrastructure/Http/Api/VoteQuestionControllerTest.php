<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Functional\Infrastructure\Http\Api;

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
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

require_once __DIR__ . '/ApiTestHelpers.php';

uses(WebTestCase::class);

afterEach(fn () => Mockery::close());

function installVoteQuestionHandler(
    KernelBrowser $browser,
    QuestionId $questionId,
    UserId $ownerId,
    UserId $voterId,
    bool $allowVote,
    bool $alreadyVoted = false,
): void {
    $owner = Mockery::mock(User::class);
    $owner->shouldReceive('userId')->andReturn($ownerId);
    $question = Mockery::mock(Question::class);
    $question->shouldReceive('user')->andReturn($owner);
    $questions = Mockery::mock(QuestionRepository::class);
    $questions->shouldReceive('withQuestionId')
        ->with(Mockery::on(static fn (QuestionId $id): bool => $id->equalsTo($questionId)))
        ->andReturn($question);
    $users = Mockery::mock(UserRepository::class);
    $votes = Mockery::mock(QuestionVoteRepository::class);
    $transaction = Mockery::mock(Transaction::class);

    if ($allowVote || $alreadyVoted) {
        $voter = Mockery::mock(User::class);
        $users->shouldReceive('withUserId')
            ->with(Mockery::on(static fn (UserId $id): bool => $id->equalsTo($voterId)))
            ->andReturn($voter);
        $votes->shouldReceive('hasVote')->with($question, $voter)->andReturn($alreadyVoted);

        if ($allowVote) {
            $question->shouldReceive('addVote')->with(VoteIntention::Up)->once();
            $votes->shouldReceive('add')
                ->once()
                ->with(Mockery::on(static fn ($vote): bool => $vote->intention() === VoteIntention::Up));
            $transaction->shouldReceive('run')
                ->once()
                ->andReturnUsing(static fn (callable $operation): mixed => $operation());
        } else {
            $question->shouldNotReceive('addVote');
            $votes->shouldNotReceive('add');
            $transaction->shouldNotReceive('run');
        }
    } else {
        $users->shouldNotReceive('withUserId');
        $votes->shouldNotReceive('hasVote');
        $votes->shouldNotReceive('add');
        $transaction->shouldNotReceive('run');
    }

    $browser->getContainer()->set(
        VoteQuestionHandler::class,
        new VoteQuestionHandler($questions, $users, $votes, $transaction),
    );
}

function castQuestionVote(KernelBrowser $browser, string $questionId, string $token, string $intention = 'up'): void
{
    $browser->request(
        'POST',
        '/api/questions/' . $questionId . '/votes',
        server: [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
            'CONTENT_TYPE' => 'application/vnd.api+json',
        ],
        content: json_encode([
            'data' => [
                'type' => 'question-votes',
                'attributes' => ['intention' => $intention],
            ],
        ], JSON_THROW_ON_ERROR),
    );
}

it('records a vote from a user other than the question owner', function () {
    [$browser, $userId] = apiBrowser(static::createClient());
    $questionId = QuestionId::generate();
    installVoteQuestionHandler($browser, $questionId, UserId::generate(), UserId::fromString($userId), allowVote: true);
    $token = apiAccessToken($browser, 'forum:write');

    castQuestionVote($browser, (string) $questionId, $token);

    expect($browser->getResponse()->getStatusCode())->toBe(204);
});

it('forbids the question owner from voting on their own question', function () {
    [$browser, $userId] = apiBrowser(static::createClient());
    $questionId = QuestionId::generate();
    $ownerId = UserId::fromString($userId);
    installVoteQuestionHandler($browser, $questionId, $ownerId, $ownerId, allowVote: false);
    $token = apiAccessToken($browser, 'forum:write');

    castQuestionVote($browser, (string) $questionId, $token);

    expect($browser->getResponse()->getStatusCode())->toBe(403);
});

it('rejects a second vote on the same question', function () {
    [$browser, $userId] = apiBrowser(static::createClient());
    $questionId = QuestionId::generate();
    installVoteQuestionHandler(
        $browser,
        $questionId,
        UserId::generate(),
        UserId::fromString($userId),
        allowVote: false,
        alreadyVoted: true,
    );
    $token = apiAccessToken($browser, 'forum:write');

    castQuestionVote($browser, (string) $questionId, $token);

    expect($browser->getResponse()->getStatusCode())->toBe(409);
});

it('rejects an unsupported vote intention', function () {
    [$browser, $userId] = apiBrowser(static::createClient());
    $questionId = QuestionId::generate();
    installVoteQuestionHandler($browser, $questionId, UserId::generate(), UserId::fromString($userId), allowVote: false);
    $token = apiAccessToken($browser, 'forum:write');

    castQuestionVote($browser, (string) $questionId, $token, 'sideways');

    expect($browser->getResponse()->getStatusCode())->toBe(400);
});

it('requires the forum write scope to vote', function () {
    [$browser, $userId] = apiBrowser(static::createClient());
    $questionId = QuestionId::generate();
    installVoteQuestionHandler($browser, $questionId, UserId::generate(), UserId::fromString($userId), allowVote: false);
    $token = apiAccessToken($browser, 'forum:read');

    castQuestionVote($browser, (string) $questionId, $token);

    expect($browser->getResponse()->getStatusCode())->toBe(403);
});