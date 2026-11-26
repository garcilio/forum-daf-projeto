<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Functional\Infrastructure\Http\Api;

use App\Application\Forum\ListQuestions\QuestionList;
use App\Application\Forum\ListQuestions\QuestionListQuery;
use App\Application\Forum\QuestionReader;
use App\Application\Shared\Page;
use App\Application\Shared\Pagination;
use App\Domain\Identity\User\UserId;
use Mockery;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

require_once __DIR__ . '/ApiTestHelpers.php';

uses(WebTestCase::class);

afterEach(fn () => Mockery::close());

const QUESTIONS_URL = 'http://localhost:8086/api/questions';

/**
 * Makes the list of questions answer every search with the page, instead of reading the
 * database, and remember the queries it was asked.
 *
 * @param list<QuestionListQuery> $asked Gets the queries the reader is asked.
 */
function questionsAnswering(KernelBrowser $browser, Page $page, array &$asked): void
{
    $reader = Mockery::mock(QuestionReader::class);
    $reader->shouldReceive('search')->andReturnUsing(function (QuestionListQuery $query) use ($page, &$asked): Page {
        $asked[] = $query;

        return $page;
    });
    $browser->getContainer()->set(QuestionList::class, new QuestionList($reader));
}

/**
 * @param array<string, mixed> $query
 */
function questionsGet(KernelBrowser $browser, string $token, array $query = []): array
{
    return apiGet($browser, '/api/questions' . ($query ? '?' . http_build_query($query) : ''), $token);
}

it('passes the filter and the page to the query, and keeps the filter in the links', function () {
    [$browser] = apiBrowser(static::createClient());
    $asked = [];
    questionsAnswering($browser, new Page([], new Pagination(2, 5, 12)), $asked);
    $token = apiAccessToken($browser, 'forum:read');
    $owner = UserId::generate()->value();

    $document = questionsGet($browser, $token, [
        'filter' => ['text' => 'symfony', 'owner' => $owner],
        'page' => ['number' => 2, 'size' => 5],
    ]);

    expect($browser->getResponse()->getStatusCode())->toBe(200)
        ->and($asked)->toHaveCount(1)
        ->and($asked[0]->filter->text)->toBe('symfony')
        ->and($asked[0]->filter->owner->value())->toBe($owner)
        ->and($asked[0]->pageRequest->number)->toBe(2)
        ->and($asked[0]->pageRequest->size)->toBe(5)
        ->and($document['links']['next'])->toBe(
            QUESTIONS_URL . '?filter%5Btext%5D=symfony&filter%5Bowner%5D=' . $owner . '&page%5Bnumber%5D=3&page%5Bsize%5D=5',
        );
});

it('asks for the questions with no filter when the query string has none', function () {
    [$browser] = apiBrowser(static::createClient());
    $asked = [];
    questionsAnswering($browser, new Page([], new Pagination(1, 20, 0)), $asked);
    $token = apiAccessToken($browser, 'forum:read');

    $document = questionsGet($browser, $token);

    expect($asked[0]->filter->text)->toBeNull()
        ->and($asked[0]->filter->owner)->toBeNull()
        ->and($document['links']['self'])->toBe(QUESTIONS_URL . '?page%5Bnumber%5D=1&page%5Bsize%5D=20');
});

it('refuses a filter that is not valid, and says which parameter', function (array $query, string $parameter) {
    [$browser] = apiBrowser(static::createClient());
    $reader = Mockery::mock(QuestionReader::class);
    $reader->shouldNotReceive('search');
    $browser->getContainer()->set(QuestionList::class, new QuestionList($reader));
    $token = apiAccessToken($browser, 'forum:read');

    $document = questionsGet($browser, $token, $query);

    expect($browser->getResponse()->getStatusCode())->toBe(400)
        ->and($document['errors'][0]['status'])->toBe('400')
        ->and($document['errors'][0]['source'])->toBe(['parameter' => $parameter]);
})->with([
    'an owner that is not an identifier' => [['filter' => ['owner' => 'john']], 'filter[owner]'],
    'a text that is too long' => [['filter' => ['text' => str_repeat('a', 101)]], 'filter[text]'],
]);
