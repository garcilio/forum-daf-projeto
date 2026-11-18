<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Functional\Infrastructure\Http\Admin;

use App\Application\Identity\CountUsers\CountUsers;
use App\Application\Identity\ListUsers\ListUsers;
use App\Application\Identity\ListUsers\ListUsersQuery;
use App\Application\Identity\UserReader;
use App\Application\Identity\UserTotals;
use App\Application\Identity\UserView;
use App\Application\Shared\Page;
use App\Application\Shared\Pagination;
use App\Domain\Identity\User;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\HashedPassword;
use App\Domain\Identity\User\UserId;
use App\Domain\Identity\UserRepository;
use App\Infrastructure\Security\SecurityUser;
use App\Infrastructure\Security\SecurityUserProvider;
use Mockery;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

uses(WebTestCase::class);

afterEach(fn () => Mockery::close());

/**
 * Signs in a user with the given roles and makes the page read from a reader that answers every
 * search with the views, and remembers the queries.
 *
 * @param list<string> $roles
 * @param list<UserView> $views
 * @param list<ListUsersQuery> $asked Gets the queries the reader is asked.
 */
function adminBrowser(KernelBrowser $browser, array $roles, array $views = [], array &$asked = []): UserId
{
    $browser->disableReboot();

    $me = UserId::generate();
    $browser->loginUser(new SecurityUser($me->value(), 'Me', 'me@example.com', 'hash', $roles));

    // The session user is refreshed on every request: from this repository, not the database.
    $user = Mockery::mock(User::class);
    $user->shouldReceive('userId')->andReturn($me);
    $user->shouldReceive('name')->andReturn('Me');
    $user->shouldReceive('email')->andReturn(Email::fromString('me@example.com'));
    $user->shouldReceive('password')->andReturn(HashedPassword::fromHash('hash'));
    $user->shouldReceive('isAdmin')->andReturn(in_array('ROLE_ADMIN', $roles, true));
    $user->shouldReceive('isBanned')->andReturn(false);
    $users = Mockery::mock(UserRepository::class);
    $users->shouldReceive('findById')->andReturn($user);
    $users->shouldReceive('findByEmail')->andReturn($user);
    $browser->getContainer()->set(SecurityUserProvider::class, new SecurityUserProvider($users));

    $reader = Mockery::mock(UserReader::class);
    $reader->shouldReceive('search')->andReturnUsing(
        function (ListUsersQuery $query) use ($views, &$asked): Page {
            $asked[] = $query;

            return new Page($views, new Pagination(1, 100, count($views)));
        },
    );
    $reader->shouldReceive('totals')->andReturn(new UserTotals(12, 3, 0));
    $browser->getContainer()->set(ListUsers::class, new ListUsers($reader));
    $browser->getContainer()->set(CountUsers::class, new CountUsers($reader));

    return $me;
}

it('shows the users, their roles and the totals to an admin', function () {
    $browser = static::createClient();
    $me = adminBrowser($browser, ['ROLE_ADMIN'], [
        new UserView(UserId::generate(), 'Alice', Email::fromString('alice@example.com'), admin: true),
        new UserView(UserId::generate(), 'Bob', Email::fromString('bob@example.com')),
    ]);

    $crawler = $browser->request('GET', '/admin/users');

    expect($browser->getResponse()->getStatusCode())->toBe(200)
        ->and($crawler->filter('.stat')->eq(0)->text())->toContain('12')
        ->and($crawler->filter('.stat')->eq(1)->text())->toContain('3')
        ->and($crawler->filter('.stat')->eq(2)->text())->toContain('0')
        ->and($crawler->filter('tbody tr')->count())->toBe(2)
        ->and($crawler->filter('tbody tr')->eq(0)->text())->toContain('Alice', 'alice@example.com', 'Administrator', 'Active')
        ->and($crawler->filter('tbody tr')->eq(1)->text())->toContain('Bob', 'bob@example.com', 'User');
});

it('links to the page from the header of an admin', function () {
    $browser = static::createClient();
    adminBrowser($browser, ['ROLE_ADMIN']);

    $crawler = $browser->request('GET', '/');

    expect($crawler->filter('a.site-nav__admin')->attr('href'))->toBe('/admin/users');
});

it('does not link to the page from the header of a user that is not an admin', function () {
    $browser = static::createClient();
    adminBrowser($browser, ['ROLE_USER']);

    $crawler = $browser->request('GET', '/');

    expect($crawler->filter('a.site-nav__admin')->count())->toBe(0);
});

it('narrows the list down to the admins and searches by text', function () {
    $browser = static::createClient();
    $asked = [];
    adminBrowser($browser, ['ROLE_ADMIN'], [], $asked);

    $crawler = $browser->request('GET', '/admin/users', ['filter' => 'admins', 'q' => 'ali']);

    expect($browser->getResponse()->getStatusCode())->toBe(200)
        ->and($asked)->toHaveCount(1)
        ->and($asked[0]->filter->admin)->toBeTrue()
        ->and($asked[0]->filter->text)->toBe('ali')
        ->and($asked[0]->withEmail)->toBeTrue()
        ->and($crawler->filter('.segmented__item[aria-current="page"]')->text())->toBe('Admins')
        ->and($crawler->filter('td.table__empty')->count())->toBe(1);
});

it('answers a filter that does not exist with a bad request', function () {
    $browser = static::createClient();
    adminBrowser($browser, ['ROLE_ADMIN']);

    $browser->request('GET', '/admin/users', ['filter' => 'everybody']);

    expect($browser->getResponse()->getStatusCode())->toBe(400);
});

it('forbids the users that are not admins', function () {
    $browser = static::createClient();
    adminBrowser($browser, ['ROLE_USER']);

    $browser->request('GET', '/admin/users');

    expect($browser->getResponse()->getStatusCode())->toBe(403);
});

it('sends who is not signed in to the login', function () {
    $browser = static::createClient();

    $browser->request('GET', '/admin/users');

    expect($browser->getResponse()->isRedirect())->toBeTrue()
        ->and($browser->getResponse()->headers->get('Location'))->toContain('/login');
});
