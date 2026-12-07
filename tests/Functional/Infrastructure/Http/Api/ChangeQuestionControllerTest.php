<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Functional\Infrastructure\Http\Api;

use App\Application\DomainEventDispatcher;
use App\Application\Forum\ChangeQuestion\ChangeQuestionHandler;
use App\Application\Transaction;
use App\Domain\Forum\Question;
use App\Domain\Forum\Question\QuestionId;
use App\Domain\Forum\QuestionRepository;
use App\Domain\Identity\User;
use App\Domain\Identity\User\UserId;
use Mockery;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

require_once __DIR__ . '/ApiTestHelpers.php';

uses(WebTestCase::class);

afterEach(fn () => Mockery::close());

function installChangeQuestionHandler(
    KernelBrowser $browser,
    QuestionId $questionId,
    UserId $ownerId,
    bool $allowChange,
): void {
    $owner = Mockery::mock(User::class);
    $owner->shouldReceive('userId')->andReturn($ownerId);
    $question = Mockery::mock(Question::class);
    $question->shouldReceive('user')->andReturn($owner);

    $questions = Mockery::mock(QuestionRepository::class);
    $questions->shouldReceive('withQuestionId')
        ->with(Mockery::on(static fn (QuestionId $id): bool => $id->equalsTo($questionId)))
        ->andReturn($question);
    if ($allowChange) {
        $question->shouldReceive('change')->once()->with('Updated title', 'Updated body');
    } else {
        $question->shouldNotReceive('change');
    }

    $transaction = Mockery::mock(Transaction::class);
    $events = Mockery::mock(DomainEventDispatcher::class);
    if ($allowChange) {
        $transaction->shouldReceive('run')
            ->once()
            ->andReturnUsing(static fn (callable $operation): mixed => $operation());
        $events->shouldReceive('dispatchEventsFrom')->once()->with($question);
    } else {
        $transaction->shouldNotReceive('run');
        $events->shouldNotReceive('dispatchEventsFrom');
    }

    $browser->getContainer()->set(
        ChangeQuestionHandler::class,
        new ChangeQuestionHandler($questions, $transaction, $events),
    );
}

function updateQuestion(KernelBrowser $browser, string $questionId, string $token): void
{
    $browser->request(
        'PATCH',
        '/api/questions/' . $questionId,
        server: [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
            'CONTENT_TYPE' => 'application/vnd.api+json',
        ],
        content: json_encode([
            'data' => [
                'type' => 'questions',
                'attributes' => [
                    'title' => 'Updated title',
                    'body' => 'Updated body',
                ],
            ],
        ], JSON_THROW_ON_ERROR),
    );
}

it('updates a question using the URL identifier and the authenticated owner', function () {
    [$browser, $userId] = apiBrowser(static::createClient());
    $questionId = QuestionId::generate();
    $actorId = UserId::fromString($userId);
    installChangeQuestionHandler($browser, $questionId, $actorId, allowChange: true);
    $token = apiAccessToken($browser, 'forum:write');

    updateQuestion($browser, (string) $questionId, $token);

    expect($browser->getResponse()->getStatusCode())->toBe(204);
});

it('forbids a user other than the owner from editing a question', function () {
    [$browser] = apiBrowser(static::createClient());
    $questionId = QuestionId::generate();
    installChangeQuestionHandler($browser, $questionId, UserId::generate(), allowChange: false);
    $token = apiAccessToken($browser, 'forum:write');

    updateQuestion($browser, (string) $questionId, $token);

    expect($browser->getResponse()->getStatusCode())->toBe(403);
});

it('requires the forum write scope to edit a question', function () {
    [$browser, $userId] = apiBrowser(static::createClient());
    $questionId = QuestionId::generate();
    $actorId = UserId::fromString($userId);
    installChangeQuestionHandler($browser, $questionId, $actorId, allowChange: false);
    $token = apiAccessToken($browser, 'forum:read');

    updateQuestion($browser, (string) $questionId, $token);

    expect($browser->getResponse()->getStatusCode())->toBe(403);
});