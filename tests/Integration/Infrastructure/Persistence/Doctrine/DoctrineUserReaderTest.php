<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\Persistence\Doctrine;

use App\Application\Identity\ListUsers\ListUsersQuery;
use App\Application\Identity\ListUsers\UserFilter;
use App\Application\Identity\UserView;
use App\Application\Shared\PageRequest;
use App\Domain\Identity\User;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\HashedPassword;
use App\Domain\Identity\User\UserId;
use App\Infrastructure\Persistence\Doctrine\DoctrineUserReader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Runs against the real "app_test" database: bin/console doctrine:database:create --env=test
 * and doctrine:migrations:migrate --env=test prepare it. Every test is rolled back.
 */
uses(KernelTestCase::class);

/**
 * @param list<UserView> $views
 *
 * @return list<string>
 */
function readNames(iterable $views): array
{
    return array_map(static fn (UserView $view): string => $view->name, [...$views]);
}

beforeEach(function () {
    static::bootKernel();

    $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);
    $connection = $this->entityManager->getConnection();
    $connection->beginTransaction();
    // The list shows every user there is: start from none (rolled back after the test).
    $connection->executeStatement('DELETE FROM users');

    $register = function (string $name, string $email, bool $admin = false): void {
        $user = User::register($name, Email::fromString($email), HashedPassword::fromHash('$2y$04$hash'));
        if ($admin) {
            $user->promote();
        }
        $this->entityManager->persist($user);
    };
    $register('carol', 'carol@work.org');
    $register('Alice Admin', 'alice@example.com', admin: true);
    $register('bob the builder', 'bob@example.com');
    $register('Dave 100%', 'dave@example.com');
    $register('Eve_Snake', 'eve@example.com');
    $register('Twin', 'twin.one@example.com');
    $register('Twin', 'twin.two@example.com');
    $this->entityManager->flush();
    // Forget the instances, so nothing but the reader tells what is in the database.
    $this->entityManager->clear();

    $this->reader = new DoctrineUserReader($this->entityManager);
});

afterEach(function () {
    $connection = $this->entityManager->getConnection();
    if ($connection->isTransactionActive()) {
        $connection->rollBack();
    }
});

it('lists the users in alphabetical order of their names, whatever the case', function () {
    $page = $this->reader->search(new ListUsersQuery());

    expect(readNames($page))->toBe(['Alice Admin', 'bob the builder', 'carol', 'Dave 100%', 'Eve_Snake', 'Twin', 'Twin'])
        ->and($page->total())->toBe(7)
        ->and($page->count())->toBe(7);
});

it('shows the users as read models, with the identifier and the email as value objects', function () {
    $page = $this->reader->search(new ListUsersQuery(new UserFilter(text: 'carol')));

    expect($page->items())->toHaveCount(1)
        ->and($page->items()[0])->toBeInstanceOf(UserView::class)
        ->and($page->items()[0]->id)->toBeInstanceOf(UserId::class)
        ->and($page->items()[0]->email)->toBeInstanceOf(Email::class)
        ->and((string) $page->items()[0]->email)->toBe('carol@work.org');
});

it('does not build the user aggregate to show a list', function () {
    $this->reader->search(new ListUsersQuery());

    expect($this->entityManager->getUnitOfWork()->getIdentityMap())->toBe([]);
});

it('returns one page at a time, and tells how many users there are', function () {
    $second = $this->reader->search(new ListUsersQuery(page: new PageRequest(number: 2, size: 3)));

    expect(readNames($second))->toBe(['Dave 100%', 'Eve_Snake', 'Twin'])
        ->and($second->count())->toBe(3)
        ->and($second->total())->toBe(7)
        ->and($second->pagination()->pages())->toBe(3)
        ->and($second->pagination()->number)->toBe(2);
});

it('returns the rest of the users on the last page', function () {
    $last = $this->reader->search(new ListUsersQuery(page: new PageRequest(number: 3, size: 3)));

    expect(readNames($last))->toBe(['Twin'])
        ->and($last->total())->toBe(7);
});

it('never shows a user on two pages, even when their names are the same', function () {
    $ids = [];
    foreach ([1, 2, 3, 4] as $number) {
        $page = $this->reader->search(new ListUsersQuery(page: new PageRequest(number: $number, size: 2)));
        foreach ($page as $view) {
            $ids[] = $view->id->value();
        }
    }

    expect($ids)->toHaveCount(7)
        ->and(array_unique($ids))->toHaveCount(7);
});

it('answers with no users, but the total, for a page after the last one', function () {
    $page = $this->reader->search(new ListUsersQuery(page: new PageRequest(number: 9, size: 5)));

    expect($page->items())->toBe([])
        ->and($page->total())->toBe(7)
        ->and($page->pagination()->number)->toBe(9);
});

it('finds the users whose name contains the text, whatever the case', function () {
    $page = $this->reader->search(new ListUsersQuery(new UserFilter(text: 'BUILD')));

    expect(readNames($page))->toBe(['bob the builder'])
        ->and($page->total())->toBe(1);
});

it('takes the text as data, not as a pattern', function () {
    $percent = $this->reader->search(new ListUsersQuery(new UserFilter(text: '%')));
    $underscore = $this->reader->search(new ListUsersQuery(new UserFilter(text: '_')));
    $escape = $this->reader->search(new ListUsersQuery(new UserFilter(text: '!')));

    expect(readNames($percent))->toBe(['Dave 100%'])
        ->and(readNames($underscore))->toBe(['Eve_Snake'])
        ->and($escape->items())->toBe([]);
});

it('does not search the email addresses of a caller that may not see them', function () {
    $page = $this->reader->search(new ListUsersQuery(new UserFilter(text: 'work.org'), withEmail: false));

    expect($page->items())->toBe([])
        ->and($page->total())->toBe(0);
});

it('searches the email addresses too for a caller that may see them', function () {
    $page = $this->reader->search(new ListUsersQuery(new UserFilter(text: 'WORK.ORG'), withEmail: true));

    expect(readNames($page))->toBe(['carol']);
});

it('finds the admins', function () {
    $page = $this->reader->search(new ListUsersQuery(new UserFilter(admin: true)));

    expect(readNames($page))->toBe(['Alice Admin'])
        ->and($page->total())->toBe(1);
});

it('finds the users that are not admins', function () {
    $page = $this->reader->search(new ListUsersQuery(new UserFilter(admin: false)));

    expect(readNames($page))->toBe(['bob the builder', 'carol', 'Dave 100%', 'Eve_Snake', 'Twin', 'Twin'])
        ->and($page->total())->toBe(6);
});

it('combines the criteria', function () {
    $both = $this->reader->search(new ListUsersQuery(new UserFilter(text: 'a', admin: false), withEmail: false));
    $none = $this->reader->search(new ListUsersQuery(new UserFilter(text: 'alice', admin: false)));

    expect(readNames($both))->toBe(['carol', 'Dave 100%', 'Eve_Snake'])
        ->and($none->items())->toBe([]);
});

it('finds nobody banned, as nobody can be banned yet', function () {
    $page = $this->reader->search(new ListUsersQuery(new UserFilter(banned: true)));

    expect($page->items())->toBe([])
        ->and($page->total())->toBe(0);
});

it('does not narrow the users down with banned=false while nobody can be banned', function () {
    $page = $this->reader->search(new ListUsersQuery(new UserFilter(banned: false)));

    expect($page->total())->toBe(7);
});

it('finds the users that are banned and leaves them out of banned=false')->todo();
