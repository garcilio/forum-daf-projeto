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
use App\Application\Forum\PostQuestion\PostQuestionHandler;
use App\Application\Transaction;
use App\Domain\Forum\Question;
use App\Domain\Forum\QuestionRepository;
use App\Domain\Identity\User;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\HashedPassword;
use App\Domain\Identity\UserRepository;
use Mockery;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

require_once __DIR__ . '/ForumTestHelpers.php';

uses(WebTestCase::class);

afterEach(fn () => Mockery::close());

const ASK_BODY = 'I run composer require and nothing happens at all, not even an error.';

/**
 * Makes the page post the questions to doubles instead of the database.
 *
 * @param list<Question> $posted Gets the questions that were posted.
 */
function postQuestionsTo(KernelBrowser $browser, array &$posted): void
{
    $author = User::register('Me', Email::fromString('me@example.com'), HashedPassword::fromHash('hash'));
    $users = Mockery::mock(UserRepository::class);
    $users->shouldReceive('findById')->andReturn($author);
    $questions = Mockery::mock(QuestionRepository::class);
    $questions->shouldReceive('add')->andReturnUsing(function (Question $question) use (&$posted): Question {
        $posted[] = $question;

        return $question;
    });
    $transaction = Mockery::mock(Transaction::class);
    $transaction->shouldReceive('run')->andReturnUsing(fn (callable $operation) => $operation());
    $dispatcher = Mockery::mock(DomainEventDispatcher::class);
    $dispatcher->shouldReceive('dispatchEventsFrom');

    $browser->getContainer()->set(
        PostQuestionHandler::class,
        new PostQuestionHandler($users, $questions, $transaction, $dispatcher),
    );
}

it('sends a visitor to sign in before asking a question', function () {
    $browser = static::createClient();

    $browser->request('GET', '/questions/new');

    expect($browser->getResponse()->isRedirect())->toBeTrue()
        ->and($browser->getResponse()->headers->get('Location'))->toEndWith('/login');
});

it('shows the form to a signed in user', function () {
    $browser = static::createClient();
    signInForumUser($browser);

    $crawler = $browser->request('GET', '/questions/new');

    expect($browser->getResponse()->getStatusCode())->toBe(200)
        ->and($crawler->filter('h1')->text())->toBe('Ask a question')
        ->and($crawler->filter('input[name="ask_question_form[title]"]')->count())->toBe(1)
        ->and($crawler->filter('textarea[name="ask_question_form[body]"]')->count())->toBe(1);
});

it('posts the question and opens its page', function () {
    $browser = static::createClient();
    signInForumUser($browser);
    $posted = [];
    postQuestionsTo($browser, $posted);
    $crawler = $browser->request('GET', '/questions/new');

    $browser->submit($crawler->selectButton('Post your question')->form([
        'ask_question_form[title]' => '  How to install Symfony?  ',
        'ask_question_form[body]' => ASK_BODY,
    ]));

    expect($posted)->toHaveCount(1)
        ->and($posted[0]->title())->toBe('How to install Symfony?')
        ->and($posted[0]->body())->toBe(ASK_BODY)
        ->and($browser->getResponse()->headers->get('Location'))
            ->toBe('/questions/' . $posted[0]->questionId()->value());
});

it('refuses a question that is not valid and says why', function (string $title, string $body, string $message) {
    $browser = static::createClient();
    signInForumUser($browser);
    $posted = [];
    postQuestionsTo($browser, $posted);
    $crawler = $browser->request('GET', '/questions/new');

    $crawler = $browser->submit($crawler->selectButton('Post your question')->form([
        'ask_question_form[title]' => $title,
        'ask_question_form[body]' => $body,
    ]));

    expect($browser->getResponse()->getStatusCode())->toBe(422)
        ->and($posted)->toBe([])
        ->and($crawler->filter('.field__errors')->text())->toContain($message);
})->with([
    'no title' => ['   ', ASK_BODY, 'Please give your question a title.'],
    'a title that is too long' => [str_repeat('a', 256), ASK_BODY, 'The title can have at most 255 characters.'],
    'no body' => ['A title', '', 'Please describe your problem.'],
    'a body that is too short' => ['A title', 'Too short.', 'at least 30 characters'],
]);

it('offers to ask a question from the header of a signed in user', function () {
    $browser = static::createClient();
    signInForumUser($browser);
    listQuestionsFrom($browser, new \App\Application\Shared\Page([], new \App\Application\Shared\Pagination(1, 10, 0)));

    $crawler = $browser->request('GET', '/');

    expect($crawler->filter('.site-header a[href="/questions/new"]')->text())->toBe('Ask question');
});
