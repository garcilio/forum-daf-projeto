<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Functional\Infrastructure\Http\Forum;

use App\Application\Forum\ReadQuestion\ReadQuestion;
use App\Application\Shared\Page;
use App\Application\Shared\Pagination;
use App\Domain\Forum\Question;
use App\Domain\Forum\QuestionRepository;
use App\Domain\Identity\User;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\HashedPassword;
use App\Domain\Shared\Exception\EntityNotFound;
use Mockery;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

require_once __DIR__ . '/ForumTestHelpers.php';

uses(WebTestCase::class);

afterEach(fn () => Mockery::close());

// ---------- Home ----------

it('shows the latest questions on the home page, each linked to its page', function () {
    $browser = static::createClient();
    $asked = [];
    $first = questionView('How to install Symfony?', 'Alice');
    listQuestionsFrom($browser, new Page([$first, questionView('Pest or PHPUnit')], new Pagination(1, 5, 2)), $asked);

    $crawler = $browser->request('GET', '/');

    expect($browser->getResponse()->getStatusCode())->toBe(200)
        ->and($crawler->filter('.q-row')->count())->toBe(2)
        ->and($crawler->filter('.q-row')->eq(0)->text())->toContain('How to install Symfony?', 'Alice', 'Nov 20, 2026')
        ->and($crawler->filter('.q-row__title')->eq(0)->attr('href'))->toBe('/questions/' . $first->questionId->value())
        ->and($crawler->filter('.q-list__more a')->attr('href'))->toBe('/questions')
        ->and($asked[0]->pageRequest->number)->toBe(1)
        ->and($asked[0]->pageRequest->size)->toBe(5)
        ->and($asked[0]->filter->text)->toBeNull()
        ->and($asked[0]->filter->owner)->toBeNull();
});

it('says on the home page when there are no questions yet', function () {
    $browser = static::createClient();
    listQuestionsFrom($browser, new Page([], new Pagination(1, 5, 0)));

    $crawler = $browser->request('GET', '/');

    expect($crawler->filter('.q-list__empty')->text())->toBe('No one has asked a question yet.')
        ->and($crawler->filter('.q-list__more')->count())->toBe(0);
});

it('searches the questions from the hero of the home page', function () {
    $browser = static::createClient();
    listQuestionsFrom($browser, new Page([], new Pagination(1, 5, 0)));

    $crawler = $browser->request('GET', '/');

    expect($crawler->filter('form.hero-search')->attr('action'))->toBe('/questions')
        ->and($crawler->filter('form.hero-search input')->attr('name'))->toBe('q');
});

it('invites a visitor to ask or sign in', function () {
    $browser = static::createClient();
    listQuestionsFrom($browser, new Page([], new Pagination(1, 5, 0)));

    $visitor = $browser->request('GET', '/');
    $visitorActions = $visitor->filter('.cta__actions a')->each(fn ($link) => $link->text());

    expect($visitorActions)->toBe(['Ask a question', 'Sign in']);
});

it('only invites a signed in user to ask', function () {
    $browser = static::createClient();
    signInForumUser($browser);
    listQuestionsFrom($browser, new Page([], new Pagination(1, 5, 0)));

    $crawler = $browser->request('GET', '/');

    expect($crawler->filter('.cta__actions a')->each(fn ($link) => $link->text()))->toBe(['Ask a question']);
});

// ---------- Questions ----------

it('lists the questions with an excerpt and their author, a page at a time', function () {
    $browser = static::createClient();
    $asked = [];
    $body = str_repeat('word ', 60);
    listQuestionsFrom($browser, new Page([questionView('A long one', 'Filipe Silva', $body)], new Pagination(1, 10, 1)), $asked);

    $crawler = $browser->request('GET', '/questions');

    expect($browser->getResponse()->getStatusCode())->toBe(200)
        ->and($crawler->filter('h1')->text())->toBe('All questions')
        ->and($crawler->filter('.q-row__excerpt')->text())->toEndWith('…')
        ->and($crawler->filter('.q-row .avatar')->text())->toBe('FS')
        ->and($crawler->filter('.q-row__meta')->text())->toContain('Filipe Silva', 'asked Nov 20, 2026')
        ->and($crawler->filter('.pagination')->text())->toContain('Showing 1–1 of 1 question')
        ->and($crawler->filter('.pagination__item')->count())->toBe(0)
        ->and($asked[0]->pageRequest->size)->toBe(10)
        ->and($asked[0]->filter->text)->toBeNull();
});

it('searches the questions and keeps the search in the pages', function () {
    $browser = static::createClient();
    $asked = [];
    listQuestionsFrom($browser, new Page([questionView('Symfony forms')], new Pagination(5, 10, 95)), $asked);

    $crawler = $browser->request('GET', '/questions?q=symfony&page=5');
    $pages = $crawler->filter('.pagination__pages > *')->each(fn ($item) => trim($item->text()));

    expect($asked[0]->filter->text)->toBe('symfony')
        ->and($asked[0]->pageRequest->number)->toBe(5)
        ->and($crawler->filter('h1')->text())->toBe('Search results')
        ->and($crawler->filter('.page-head')->text())->toContain('95 questions match “symfony”.')
        ->and($crawler->filter('#q-search')->attr('value'))->toBe('symfony')
        ->and($crawler->filter('.pagination')->text())->toContain('Showing 41–50 of 95 questions')
        ->and($pages)->toBe(['', '1', '…', '4', '5', '6', '…', '10', ''])
        ->and($crawler->filter('.pagination__item[aria-current="page"]')->text())->toBe('5')
        ->and($crawler->filter('.pagination a[rel="prev"]')->attr('href'))->toBe('/questions?q=symfony&page=4')
        ->and($crawler->filter('.pagination a[rel="next"]')->attr('href'))->toBe('/questions?q=symfony&page=6');
});

it('says when no question matches the search', function () {
    $browser = static::createClient();
    listQuestionsFrom($browser, new Page([], new Pagination(1, 10, 0)));

    $crawler = $browser->request('GET', '/questions?q=nothing');

    expect($crawler->filter('.q-list__empty')->text())->toBe('No question matches “nothing”.')
        ->and($crawler->filter('.pagination')->count())->toBe(0);
});

it('refuses a query string of the questions that is not valid', function (string $query) {
    $browser = static::createClient();
    listQuestionsFrom($browser, new Page([], new Pagination(1, 10, 0)));

    $browser->request('GET', '/questions?' . $query);

    expect($browser->getResponse()->getStatusCode())->toBe(400);
})->with([
    'page zero' => 'page=0',
    'a text that is too long' => 'q=' . str_repeat('a', 101),
]);

it('shows how many questions the signed in user asked beside the list', function () {
    $browser = static::createClient();
    $me = signInForumUser($browser);
    $asked = [];
    listQuestionsFrom($browser, new Page([], new Pagination(1, 1, 4)), $asked);

    $crawler = $browser->request('GET', '/questions');

    expect($crawler->filter('.activity-box')->text())->toContain('You asked 4 questions.')
        ->and($crawler->filter('.activity-box a')->attr('href'))->toBe('/activity')
        ->and($asked[1]->filter->owner->equalsTo($me))->toBeTrue();
});

it('shows no activity beside the list to a visitor', function () {
    $browser = static::createClient();
    listQuestionsFrom($browser, new Page([], new Pagination(1, 10, 0)));

    $crawler = $browser->request('GET', '/questions');

    expect($crawler->filter('.activity-box')->count())->toBe(0);
});

// ---------- My activity ----------

it('sends a visitor to sign in before showing their activity', function () {
    $browser = static::createClient();

    $browser->request('GET', '/activity');

    expect($browser->getResponse()->isRedirect())->toBeTrue()
        ->and($browser->getResponse()->headers->get('Location'))->toEndWith('/login');
});

it('shows the questions of the signed in user in their activity', function () {
    $browser = static::createClient();
    $me = signInForumUser($browser);
    $asked = [];
    listQuestionsFrom($browser, new Page([questionView('My first question', 'Me')], new Pagination(1, 10, 1)), $asked);

    $crawler = $browser->request('GET', '/activity');

    expect($browser->getResponse()->getStatusCode())->toBe(200)
        ->and($asked[0]->filter->owner->equalsTo($me))->toBeTrue()
        ->and($crawler->filter('h1')->text())->toBe('Me')
        ->and($crawler->filter('.stat')->text())->toContain('Questions', '1')
        ->and($crawler->filter('.tabs__item[aria-current="page"]')->text())->toBe('My questions')
        ->and($crawler->filter('.q-row')->text())->toContain('My first question', 'asked Nov 20, 2026');
});

it('invites the signed in user to ask when they have not asked anything', function () {
    $browser = static::createClient();
    signInForumUser($browser);
    listQuestionsFrom($browser, new Page([], new Pagination(1, 10, 0)));

    $crawler = $browser->request('GET', '/activity');

    expect($crawler->filter('.q-list__empty')->text())->toContain('You have not asked any question yet.')
        ->and($crawler->filter('.q-list__empty a')->attr('href'))->toBe('/questions/new');
});

it('links to the questions, and to the activity of a signed in user, from the header', function () {
    $browser = static::createClient();
    signInForumUser($browser);
    listQuestionsFrom($browser, new Page([], new Pagination(1, 5, 0)));

    $crawler = $browser->request('GET', '/');

    expect($crawler->filter('.site-nav a')->each(fn ($link) => $link->text()))->toBe(['Questions', 'My activity'])
        ->and($crawler->filter('.user-menu a[href="/activity"]')->count())->toBe(1)
        ->and($crawler->filter('form.header-search')->attr('action'))->toBe('/questions');
});

it('does not link to an activity from the header of a visitor', function () {
    $browser = static::createClient();
    listQuestionsFrom($browser, new Page([], new Pagination(1, 5, 0)));

    $crawler = $browser->request('GET', '/');

    expect($crawler->filter('a[href="/activity"]')->count())->toBe(0);
});

// ---------- Question page ----------

it('shows a question with its author, and the latest other questions', function () {
    $browser = static::createClient();
    $author = User::register('Alice Brown', Email::fromString('alice@example.com'), HashedPassword::fromHash('hash'));
    $question = Question::createFromPost($author, 'How to install Symfony?', "I ran composer.\nNothing happened.");
    $questions = Mockery::mock(QuestionRepository::class);
    $questions->shouldReceive('withQuestionId')->andReturn($question);
    listQuestionsFrom($browser, new Page([
        \App\Application\Forum\QuestionView::fromQuestion($question),
        questionView('Another question'),
    ], new Pagination(1, 4, 2)));
    $browser->getContainer()->set(ReadQuestion::class, new ReadQuestion($questions));

    $crawler = $browser->request('GET', '/questions/' . $question->questionId()->value());

    expect($browser->getResponse()->getStatusCode())->toBe(200)
        ->and($crawler->filter('h1')->text())->toBe('How to install Symfony?')
        ->and($crawler->filter('.question__facts')->text())->toContain('Asked')
        ->and($crawler->filter('.question__body')->text(normalizeWhitespace: false))->toContain("I ran composer.\nNothing happened.")
        ->and($crawler->filter('.author-card')->text())->toContain('asked', 'Alice Brown')
        ->and($crawler->filter('.author-card .avatar')->text())->toBe('AB')
        ->and($crawler->filter('.side-list li')->each(fn ($item) => $item->filter('a')->text()))->toBe(['Another question']);
});

it('answers 404 for a question that does not exist', function () {
    $browser = static::createClient();
    $browser->disableReboot();
    $questions = Mockery::mock(QuestionRepository::class);
    $questions->shouldReceive('withQuestionId')->andThrow(new EntityNotFound('question', 'x'));
    $browser->getContainer()->set(ReadQuestion::class, new ReadQuestion($questions));

    $browser->request('GET', '/questions/' . Question\QuestionId::generate()->value());

    expect($browser->getResponse()->getStatusCode())->toBe(404);
});

it('answers 404 for an identifier that is not a UUID', function () {
    $browser = static::createClient();

    $browser->request('GET', '/questions/not-a-uuid');

    expect($browser->getResponse()->getStatusCode())->toBe(404);
});
