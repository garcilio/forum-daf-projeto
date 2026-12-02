<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Functional\Infrastructure\Http\Api;

use App\Application\Forum\RemoveQuestion\RemoveQuestionHandler;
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

function installQuestionRemovalHandler(
    KernelBrowser $browser,
    QuestionId $questionId,
    UserId $ownerId,
    bool $shouldRemove,
): void {
    $question = Mockery::mock(Question::class);
    $owner = Mockery::mock(User::class);
    $owner->shouldReceive('userId')->andReturn($ownerId);
    $question->shouldReceive('user')->andReturn($owner);

    $questions = Mockery::mock(QuestionRepository::class);
    $questions->shouldReceive('withQuestionId')
        ->with(Mockery::on(static fn (QuestionId $id): bool => $id->equalsTo($questionId)))
        ->andReturn($question);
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

    $browser->getContainer()->set(
        RemoveQuestionHandler::class,
        new RemoveQuestionHandler($questions, $transaction),
    );
}

it('removes a question when the owner has the forum write scope', function () {
    [$browser, $userId] = apiBrowser(static::createClient());
    $questionId = QuestionId::generate();
    installQuestionRemovalHandler($browser, $questionId, UserId::fromString($userId), shouldRemove: true);
    $token = apiAccessToken($browser, 'forum:write');

    $browser->request('DELETE', '/api/questions/' . $questionId, server: [
        'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
    ]);

    expect($browser->getResponse()->getStatusCode())->toBe(204);
});

it('forbids a non-owner who is not an administrator', function () {
    [$browser] = apiBrowser(static::createClient());
    $questionId = QuestionId::generate();
    installQuestionRemovalHandler($browser, $questionId, UserId::generate(), shouldRemove: false);
    $token = apiAccessToken($browser, 'forum:write');

    $browser->request('DELETE', '/api/questions/' . $questionId, server: [
        'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
    ]);

    expect($browser->getResponse()->getStatusCode())->toBe(403);
});

it('allows an administrator to remove another user question', function () {
    [$browser] = apiBrowser(static::createClient(), admin: true);
    $questionId = QuestionId::generate();
    installQuestionRemovalHandler($browser, $questionId, UserId::generate(), shouldRemove: true);
    $token = apiAccessToken($browser, 'forum:write');

    $browser->request('DELETE', '/api/questions/' . $questionId, server: [
        'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
    ]);

    expect($browser->getResponse()->getStatusCode())->toBe(204);
});

it('requires the forum write scope', function () {
    [$browser, $userId] = apiBrowser(static::createClient());
    $questionId = QuestionId::generate();
    installQuestionRemovalHandler($browser, $questionId, UserId::fromString($userId), shouldRemove: false);
    $token = apiAccessToken($browser, 'forum:read');

    $browser->request('DELETE', '/api/questions/' . $questionId, server: [
        'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
    ]);

    expect($browser->getResponse()->getStatusCode())->toBe(403);
});