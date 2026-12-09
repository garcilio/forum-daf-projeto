<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Functional\Infrastructure\Http\Forum;

use App\Application\DomainEventDispatcher;
use App\Application\Forum\ChangeQuestion\ChangeQuestionHandler;
use App\Application\Forum\ReadQuestion\ReadQuestion;
use App\Application\Shared\Page;
use App\Application\Shared\Pagination;
use App\Application\Transaction;
use App\Domain\Forum\Question;
use App\Domain\Forum\Question\QuestionId;
use App\Domain\Forum\QuestionRepository;
use App\Domain\Identity\User;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\UserId;
use Mockery;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

require_once __DIR__ . '/ForumTestHelpers.php';

uses(WebTestCase::class);

afterEach(fn () => Mockery::close());

function questionOwnedBy(UserId $ownerId): Question
{
    $owner = Mockery::mock(User::class);
    $owner->shouldReceive('userId')->andReturn($ownerId);
    $owner->shouldReceive('name')->andReturn('Me');
    $owner->shouldReceive('email')->andReturn(Email::fromString('me@example.com'));
    $owner->shouldReceive('isAdmin')->andReturn(false);
    $owner->shouldReceive('isBanned')->andReturn(false);

    return Question::createFromPost($owner, 'Original title', 'This question body is long enough to edit.');
}

function installQuestionForEditing(KernelBrowser $browser, Question $question): void
{
    $browser->disableReboot();
    $questions = Mockery::mock(QuestionRepository::class);
    $questions->shouldReceive('withQuestionId')->andReturn($question);
    $transaction = Mockery::mock(Transaction::class);
    $transaction->shouldReceive('run')->andReturnUsing(static fn (callable $operation): mixed => $operation());
    $events = Mockery::mock(DomainEventDispatcher::class);
    $events->shouldReceive('dispatchEventsFrom')->with($question);

    $browser->getContainer()->set(ReadQuestion::class, new ReadQuestion($questions));
    $browser->getContainer()->set(
        ChangeQuestionHandler::class,
        new ChangeQuestionHandler($questions, $transaction, $events),
    );
}

it('sends a visitor to sign in before editing a question', function () {
    $browser = static::createClient();

    $browser->request('GET', '/questions/' . QuestionId::generate()->value() . '/edit');

    expect($browser->getResponse()->isRedirect())->toBeTrue()
        ->and($browser->getResponse()->headers->get('Location'))->toEndWith('/login');
});

it('shows the question form to its owner and saves changes', function () {
    $browser = static::createClient();
    $ownerId = signInForumUser($browser);
    $question = questionOwnedBy($ownerId);
    installQuestionForEditing($browser, $question);

    $crawler = $browser->request('GET', '/questions/' . $question->questionId()->value() . '/edit');

    expect($browser->getResponse()->getStatusCode())->toBe(200)
        ->and($crawler->filter('h1')->text())->toBe('Edit question')
        ->and($crawler->filter('input[name="ask_question_form[title]"]')->attr('value'))->toBe('Original title')
        ->and($crawler->filter('textarea[name="ask_question_form[body]"]')->text())->toBe('This question body is long enough to edit.');

    $browser->submit($crawler->selectButton('Save changes')->form([
        'ask_question_form[title]' => 'Updated title',
        'ask_question_form[body]' => 'The updated body remains long enough for validation.',
    ]));

    expect($browser->getResponse()->getStatusCode())->toBe(302)
        ->and($browser->getResponse()->headers->get('Location'))->toBe('/questions/' . $question->questionId()->value())
        ->and($question->title())->toBe('Updated title')
        ->and($question->body())->toBe('The updated body remains long enough for validation.');
});

it('forbids a user from opening another user\'s edit form', function () {
    $browser = static::createClient();
    signInForumUser($browser);
    $question = questionOwnedBy(UserId::generate());
    installQuestionForEditing($browser, $question);

    $browser->request('GET', '/questions/' . $question->questionId()->value() . '/edit');

    expect($browser->getResponse()->getStatusCode())->toBe(403);
});

it('shows an edit link only to the question owner', function () {
    $browser = static::createClient();
    $ownerId = signInForumUser($browser);
    $question = questionOwnedBy($ownerId);
    installQuestionForEditing($browser, $question);
    listQuestionsFrom($browser, new Page([], new Pagination(1, 4, 0)));

    $crawler = $browser->request('GET', '/questions/' . $question->questionId()->value());

    expect($crawler->filter('a[href="/questions/' . $question->questionId()->value() . '/edit"]')->text())
        ->toBe('Edit question');
});