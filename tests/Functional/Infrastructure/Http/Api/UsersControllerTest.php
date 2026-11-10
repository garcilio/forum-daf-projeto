<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Functional\Infrastructure\Http\Api;

use App\Application\Identity\ListUsers\ListUsers;
use App\Application\Identity\ListUsers\ListUsersQuery;
use App\Application\Identity\ListUsers\UserReader;
use App\Application\Identity\ListUsers\UserSortField;
use App\Application\Identity\UserView;
use App\Application\Shared\Page;
use App\Application\Shared\Pagination;
use App\Application\Shared\SortDirection;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\UserId;
use Mockery;
use Mockery\MockInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

require_once __DIR__ . '/ApiTestHelpers.php';

uses(WebTestCase::class);

afterEach(fn () => Mockery::close());

const USERS_URL = 'http://localhost:8086/api/users';

function usersView(string $name, string $email): UserView
{
    return new UserView(UserId::generate(), $name, Email::fromString($email));
}

/**
 * Makes the list of users read from the given reader, instead of the database.
 */
function listUsersFrom(KernelBrowser $browser, UserReader $reader): void
{
    $browser->getContainer()->set(ListUsers::class, new ListUsers($reader));
}

/**
 * A reader that answers every search with the page, and remembers the queries it was asked.
 *
 * @param list<ListUsersQuery> $asked Gets the queries the reader is asked.
 */
function readerAnswering(Page $page, array &$asked): UserReader&MockInterface
{
    $reader = Mockery::mock(UserReader::class);
    $reader->shouldReceive('search')->andReturnUsing(function (ListUsersQuery $query) use ($page, &$asked): Page {
        $asked[] = $query;

        return $page;
    });

    return $reader;
}

/**
 * @param array<string, mixed> $query
 */
function usersGet(KernelBrowser $browser, string $token, array $query = []): array
{
    return apiGet($browser, '/api/users' . ($query ? '?' . http_build_query($query) : ''), $token);
}

it('lists the users as a JSON:API collection, a page at a time', function () {
    [$browser] = apiBrowser(static::createClient(), admin: true);
    $asked = [];
    $alice = usersView('Alice', 'alice@example.com');
    $bob = usersView('Bob', 'bob@example.com');
    listUsersFrom($browser, readerAnswering(new Page([$alice, $bob], new Pagination(1, 2, 5)), $asked));
    $token = apiAccessToken($browser, 'profile');

    $document = usersGet($browser, $token, ['page' => ['size' => 2]]);

    expect($browser->getResponse()->getStatusCode())->toBe(200)
        ->and($browser->getResponse()->headers->get('Content-Type'))->toBe('application/vnd.api+json')
        ->and($browser->getResponse()->headers->get('Cache-Control'))->toContain('no-store')
        ->and($document['jsonapi'])->toBe(['version' => '1.1'])
        ->and($document['data'])->toBe([
            ['type' => 'users', 'id' => $alice->id->value(), 'attributes' => ['name' => 'Alice']],
            ['type' => 'users', 'id' => $bob->id->value(), 'attributes' => ['name' => 'Bob']],
        ])
        ->and($document['meta'])->toBe(['page' => ['number' => 1, 'size' => 2, 'total' => 5, 'pages' => 3]]);
});

it('links to the other pages of the list', function () {
    [$browser] = apiBrowser(static::createClient(), admin: true);
    $asked = [];
    listUsersFrom($browser, readerAnswering(new Page([usersView('Bob', 'bob@example.com')], new Pagination(2, 1, 3)), $asked));
    $token = apiAccessToken($browser, 'profile');

    $document = usersGet($browser, $token, ['page' => ['number' => 2, 'size' => 1]]);

    expect($document['links'])->toBe([
        'self' => USERS_URL . '?page%5Bnumber%5D=2&page%5Bsize%5D=1',
        'first' => USERS_URL . '?page%5Bnumber%5D=1&page%5Bsize%5D=1',
        'last' => USERS_URL . '?page%5Bnumber%5D=3&page%5Bsize%5D=1',
        'prev' => USERS_URL . '?page%5Bnumber%5D=1&page%5Bsize%5D=1',
        'next' => USERS_URL . '?page%5Bnumber%5D=3&page%5Bsize%5D=1',
    ]);
});

it('has no link to a page before the first or after the last one', function () {
    [$browser] = apiBrowser(static::createClient(), admin: true);
    $asked = [];
    listUsersFrom($browser, readerAnswering(new Page([usersView('Bob', 'bob@example.com')], new Pagination(1, 20, 1)), $asked));
    $token = apiAccessToken($browser, 'profile');

    $document = usersGet($browser, $token);

    expect($document['links'])->not->toHaveKeys(['prev', 'next'])
        ->and($document['links'])->toHaveKeys(['self', 'first', 'last']);
});

it('passes the filter and the page to the query, and keeps the filter in the links', function () {
    [$browser] = apiBrowser(static::createClient(), admin: true);
    $asked = [];
    listUsersFrom($browser, readerAnswering(new Page([usersView('Jo', 'jo@example.com')], new Pagination(2, 5, 12)), $asked));
    $token = apiAccessToken($browser, 'profile');

    $document = usersGet($browser, $token, [
        'filter' => ['text' => 'jo', 'admin' => 'true', 'banned' => 'false'],
        'page' => ['number' => 2, 'size' => 5],
    ]);

    expect($asked)->toHaveCount(1)
        ->and($asked[0]->filter->text)->toBe('jo')
        ->and($asked[0]->filter->admin)->toBeTrue()
        ->and($asked[0]->filter->banned)->toBeFalse()
        ->and($asked[0]->page->number)->toBe(2)
        ->and($asked[0]->page->size)->toBe(5)
        ->and($document['links']['next'])->toBe(
            USERS_URL . '?filter%5Btext%5D=jo&filter%5Badmin%5D=true&filter%5Bbanned%5D=false&page%5Bnumber%5D=3&page%5Bsize%5D=5',
        );
});

it('asks for the first page, with no filter, when the query string has nothing', function () {
    [$browser] = apiBrowser(static::createClient(), admin: true);
    $asked = [];
    listUsersFrom($browser, readerAnswering(new Page([], new Pagination(1, 20, 0)), $asked));
    $token = apiAccessToken($browser, 'profile');

    usersGet($browser, $token);

    expect($asked[0]->filter->text)->toBeNull()
        ->and($asked[0]->filter->admin)->toBeNull()
        ->and($asked[0]->filter->banned)->toBeNull()
        ->and($asked[0]->page->number)->toBe(1)
        ->and($asked[0]->page->size)->toBe(20);
});

it('answers an empty list as an empty collection', function () {
    [$browser] = apiBrowser(static::createClient(), admin: true);
    $asked = [];
    listUsersFrom($browser, readerAnswering(new Page([], new Pagination(1, 20, 0)), $asked));
    $token = apiAccessToken($browser, 'profile');

    $document = usersGet($browser, $token, ['filter' => ['text' => 'nobody']]);

    expect($browser->getResponse()->getStatusCode())->toBe(200)
        ->and($document['data'])->toBe([])
        ->and($document['meta']['page'])->toBe(['number' => 1, 'size' => 20, 'total' => 0, 'pages' => 0])
        ->and($document['links']['last'])->toBe(USERS_URL . '?filter%5Btext%5D=nobody&page%5Bnumber%5D=1&page%5Bsize%5D=20');
});

it('shows the email addresses only when the token has the email scope', function () {
    [$browser] = apiBrowser(static::createClient(), admin: true);
    $asked = [];
    $alice = usersView('Alice', 'alice@example.com');
    listUsersFrom($browser, readerAnswering(new Page([$alice], new Pagination(1, 20, 1)), $asked));

    $withoutEmail = usersGet($browser, apiAccessToken($browser, 'profile'));
    $withEmail = usersGet($browser, apiAccessToken($browser, 'profile email'));

    expect($withoutEmail['data'][0]['attributes'])->toBe(['name' => 'Alice'])
        ->and($withEmail['data'][0]['attributes'])->toBe(['name' => 'Alice', 'email' => 'alice@example.com'])
        ->and($asked[0]->withEmail)->toBeFalse()
        ->and($asked[1]->withEmail)->toBeTrue();
});

it('does not let the query string ask for the email addresses', function () {
    [$browser] = apiBrowser(static::createClient(), admin: true);
    $asked = [];
    listUsersFrom($browser, readerAnswering(new Page([usersView('Alice', 'alice@example.com')], new Pagination(1, 20, 1)), $asked));
    $token = apiAccessToken($browser, 'profile');

    $document = usersGet($browser, $token, ['withEmail' => 'true', 'filter' => ['withEmail' => 'true']]);

    expect($asked[0]->withEmail)->toBeFalse()
        ->and($document['data'][0]['attributes'])->toBe(['name' => 'Alice']);
});

it('does not carry the meta and links of a page over to the next request', function () {
    [$browser] = apiBrowser(static::createClient(), admin: true);
    $pages = [
        new Page([usersView('Alice', 'alice@example.com')], new Pagination(1, 1, 2)),
        new Page([usersView('Bob', 'bob@example.com')], new Pagination(2, 1, 7)),
    ];
    $reader = Mockery::mock(UserReader::class);
    // Not an arrow function: it would copy $pages, and every search would get the first page.
    $reader->shouldReceive('search')->andReturnUsing(function () use (&$pages): Page {
        return array_shift($pages);
    });
    listUsersFrom($browser, $reader);
    $token = apiAccessToken($browser, 'profile');

    $first = usersGet($browser, $token, ['page' => ['size' => 1]]);
    $second = usersGet($browser, $token, ['page' => ['number' => 2, 'size' => 1]]);

    expect($first['meta']['page'])->toBe(['number' => 1, 'size' => 1, 'total' => 2, 'pages' => 2])
        ->and($second['meta']['page'])->toBe(['number' => 2, 'size' => 1, 'total' => 7, 'pages' => 7])
        ->and($second['links']['self'])->toBe(USERS_URL . '?page%5Bnumber%5D=2&page%5Bsize%5D=1')
        ->and($second['data'][0]['attributes'])->toBe(['name' => 'Bob']);
});

it('sorts by the names, from A to Z, when the query string asks for no sort', function (array $query) {
    [$browser] = apiBrowser(static::createClient(), admin: true);
    $asked = [];
    listUsersFrom($browser, readerAnswering(new Page([], new Pagination(1, 20, 0)), $asked));
    $token = apiAccessToken($browser, 'profile');

    $document = usersGet($browser, $token, $query);

    expect($browser->getResponse()->getStatusCode())->toBe(200)
        ->and($asked[0]->sort->keys())->toHaveCount(1)
        ->and($asked[0]->sort->keys()[0]->field)->toBe(UserSortField::Name)
        ->and($asked[0]->sort->keys()[0]->direction)->toBe(SortDirection::Ascending)
        ->and($document['links']['self'])->not->toContain('sort');
})->with([
    'no sort parameter' => [[]],
    'a blank sort parameter' => [['sort' => '']],
]);

it('passes the sort to the query, and keeps it in the links between the filter and the page', function () {
    [$browser] = apiBrowser(static::createClient(), admin: true);
    $asked = [];
    listUsersFrom($browser, readerAnswering(new Page([usersView('Jo', 'jo@example.com')], new Pagination(1, 5, 12)), $asked));
    $token = apiAccessToken($browser, 'profile email');

    $document = usersGet($browser, $token, [
        'filter' => ['admin' => 'false'],
        'sort' => '-name,email',
        'page' => ['size' => 5],
    ]);

    $keys = $asked[0]->sort->keys();
    expect($browser->getResponse()->getStatusCode())->toBe(200)
        ->and($keys)->toHaveCount(2)
        ->and($keys[0]->field)->toBe(UserSortField::Name)
        ->and($keys[0]->direction)->toBe(SortDirection::Descending)
        ->and($keys[1]->field)->toBe(UserSortField::Email)
        ->and($keys[1]->direction)->toBe(SortDirection::Ascending)
        ->and($document['links']['next'])->toBe(
            USERS_URL . '?filter%5Badmin%5D=false&sort=-name%2Cemail&page%5Bnumber%5D=2&page%5Bsize%5D=5',
        )
        ->and($document['links']['first'])->toBe(
            USERS_URL . '?filter%5Badmin%5D=false&sort=-name%2Cemail&page%5Bnumber%5D=1&page%5Bsize%5D=5',
        );
});

it('writes the sort in the links without the spaces it was sent with', function () {
    [$browser] = apiBrowser(static::createClient(), admin: true);
    $asked = [];
    listUsersFrom($browser, readerAnswering(new Page([usersView('Jo', 'jo@example.com')], new Pagination(1, 5, 12)), $asked));
    $token = apiAccessToken($browser, 'profile');

    $document = usersGet($browser, $token, ['sort' => ' -name ']);

    expect($document['links']['self'])->toBe(USERS_URL . '?sort=-name&page%5Bnumber%5D=1&page%5Bsize%5D=5');
});

it('lets a caller with the email scope sort by the email addresses', function () {
    [$browser] = apiBrowser(static::createClient(), admin: true);
    $asked = [];
    listUsersFrom($browser, readerAnswering(new Page([usersView('Jo', 'jo@example.com')], new Pagination(1, 20, 1)), $asked));
    $token = apiAccessToken($browser, 'profile email');

    usersGet($browser, $token, ['sort' => '-email']);

    expect($browser->getResponse()->getStatusCode())->toBe(200)
        ->and($asked[0]->sort->keys()[0]->field)->toBe(UserSortField::Email)
        ->and($asked[0]->sort->keys()[0]->direction)->toBe(SortDirection::Descending);
});

it('does not let a caller without the email scope sort by the email addresses', function () {
    [$browser] = apiBrowser(static::createClient(), admin: true);
    $reader = Mockery::mock(UserReader::class);
    $reader->shouldNotReceive('search');
    listUsersFrom($browser, $reader);
    $token = apiAccessToken($browser, 'profile');

    $document = usersGet($browser, $token, ['sort' => 'name,email']);

    expect($browser->getResponse()->getStatusCode())->toBe(400)
        ->and($browser->getResponse()->headers->get('Content-Type'))->toBe('application/vnd.api+json')
        ->and($document['errors'])->toBe([[
            'status' => '400',
            'title' => 'Bad Request',
            'code' => 'sort_not_allowed',
            'detail' => 'The list cannot be sorted by "email" for this caller.',
            'source' => ['parameter' => 'sort'],
            'meta' => ['field' => 'email'],
        ]]);
});

it('refuses a query string that is not valid, and says which parameter', function (array $query, string $parameter) {
    [$browser] = apiBrowser(static::createClient(), admin: true);
    $reader = Mockery::mock(UserReader::class);
    $reader->shouldNotReceive('search');
    listUsersFrom($browser, $reader);
    $token = apiAccessToken($browser, 'profile');

    $document = usersGet($browser, $token, $query);

    expect($browser->getResponse()->getStatusCode())->toBe(400)
        ->and($browser->getResponse()->headers->get('Content-Type'))->toBe('application/vnd.api+json')
        ->and($document['errors'][0]['status'])->toBe('400')
        ->and($document['errors'][0]['title'])->toBe('Bad Request')
        ->and($document['errors'][0]['detail'])->not->toBeEmpty()
        ->and($document['errors'][0]['source'])->toBe(['parameter' => $parameter]);
})->with([
    'a flag that is not true or false' => [['filter' => ['admin' => 'maybe']], 'filter[admin]'],
    'a flag the framework would read as on' => [['filter' => ['admin' => 'yes']], 'filter[admin]'],
    'a banned flag that is not true or false' => [['filter' => ['banned' => 'ture']], 'filter[banned]'],
    'a text that is too long' => [['filter' => ['text' => str_repeat('a', 101)]], 'filter[text]'],
    'a page number that is not a number' => [['page' => ['number' => 'first']], 'page[number]'],
    'a page number before the first' => [['page' => ['number' => 0]], 'page[number]'],
    'a page size that is not a number' => [['page' => ['size' => 'big']], 'page[size]'],
    'a page size of zero' => [['page' => ['size' => 0]], 'page[size]'],
    'a page size above the limit' => [['page' => ['size' => 101]], 'page[size]'],
    'a sort by something the list does not offer' => [['sort' => 'password'], 'sort'],
    'a sort by a field twice' => [['sort' => 'name,-name'], 'sort'],
    'a sort with a field with no name' => [['sort' => 'name,'], 'sort'],
]);

it('reads true and 1 as yes, and false and 0 as no', function (string $flag, bool $expected) {
    [$browser] = apiBrowser(static::createClient(), admin: true);
    $asked = [];
    listUsersFrom($browser, readerAnswering(new Page([], new Pagination(1, 20, 0)), $asked));
    $token = apiAccessToken($browser, 'profile');

    usersGet($browser, $token, ['filter' => ['admin' => $flag, 'banned' => $flag]]);

    expect($browser->getResponse()->getStatusCode())->toBe(200)
        ->and($asked[0]->filter->admin)->toBe($expected)
        ->and($asked[0]->filter->banned)->toBe($expected);
})->with([
    'true' => ['true', true],
    '1' => ['1', true],
    'false' => ['false', false],
    '0' => ['0', false],
]);

it('says every parameter that is not valid', function (array $query, array $expected) {
    [$browser] = apiBrowser(static::createClient(), admin: true);
    listUsersFrom($browser, Mockery::mock(UserReader::class));
    $token = apiAccessToken($browser, 'profile');

    $document = usersGet($browser, $token, $query);

    $parameters = array_map(static fn (array $error): string => $error['source']['parameter'], $document['errors']);
    sort($parameters);
    expect($browser->getResponse()->getStatusCode())->toBe(400)
        ->and($parameters)->toBe($expected);
})->with([
    'values of the wrong type' => [['filter' => ['admin' => 'maybe', 'banned' => 'ture']], ['filter[admin]', 'filter[banned]']],
    'values out of range' => [['page' => ['number' => 0, 'size' => 500]], ['page[number]', 'page[size]']],
    'a sort that is not valid and a page that is out of range' => [['sort' => 'nope', 'page' => ['size' => 500]], ['page[size]', 'sort']],
    // The framework checks the types first, and the ranges only when the types are right.
    'values of the wrong type and out of range' => [['filter' => ['admin' => 'maybe'], 'page' => ['size' => 500]], ['filter[admin]']],
]);

it('is for admins only', function () {
    [$browser] = apiBrowser(static::createClient(), admin: false);
    $reader = Mockery::mock(UserReader::class);
    $reader->shouldNotReceive('search');
    listUsersFrom($browser, $reader);
    $token = apiAccessToken($browser, 'profile email');

    $document = usersGet($browser, $token);

    expect($browser->getResponse()->getStatusCode())->toBe(403)
        ->and($browser->getResponse()->headers->get('Content-Type'))->toBe('application/vnd.api+json')
        ->and($document['errors'][0]['status'])->toBe('403');
});

it('does not serve a token of an admin without the profile scope', function () {
    [$browser] = apiBrowser(static::createClient(), admin: true);
    $reader = Mockery::mock(UserReader::class);
    $reader->shouldNotReceive('search');
    listUsersFrom($browser, $reader);
    $token = apiAccessToken($browser, 'forum:read');

    usersGet($browser, $token);

    expect($browser->getResponse()->getStatusCode())->toBe(403);
});

it('asks a caller without a token to authenticate', function () {
    [$browser] = apiBrowser(static::createClient(), admin: true);
    $reader = Mockery::mock(UserReader::class);
    $reader->shouldNotReceive('search');
    listUsersFrom($browser, $reader);

    $document = apiGet($browser, '/api/users');

    expect($browser->getResponse()->getStatusCode())->toBe(401)
        ->and($browser->getResponse()->headers->get('WWW-Authenticate'))->toBe('Bearer')
        ->and($document['errors'][0]['status'])->toBe('401');
});
