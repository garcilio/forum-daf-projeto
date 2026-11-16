<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Application\Identity\ListUsers;

use App\Application\Identity\ListUsers\ListUsers;
use App\Application\Identity\ListUsers\ListUsersQuery;
use App\Application\Identity\ListUsers\UserFilter;
use App\Application\Identity\UserReader;
use App\Application\Identity\UserView;
use App\Application\Shared\Page;
use App\Application\Shared\PageRequest;
use App\Application\Shared\Pagination;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\UserId;
use Mockery;

arch('the use case is immutable')
    ->expect(ListUsers::class)
    ->toBeFinal()
    ->toBeReadonly();

beforeEach(function () {
    $this->reader = Mockery::mock(UserReader::class);
    $this->listUsers = new ListUsers($this->reader);

    $this->aliceId = UserId::generate();
    $this->bobId = UserId::generate();
    $this->views = [
        new UserView($this->aliceId, 'Alice', Email::fromString('alice@example.com')),
        new UserView($this->bobId, 'Bob', Email::fromString('bob@example.com')),
    ];
});

afterEach(fn () => Mockery::close());

it('asks the reader for the users the query asks for', function () {
    $query = new ListUsersQuery(new UserFilter('a', admin: true), new PageRequest(2, 5));
    $this->reader->shouldReceive('search')->once()->with($query)
        ->andReturn(new Page([], new Pagination(2, 5, 0)));

    $page = ($this->listUsers)($query);

    expect($page)->toBeInstanceOf(Page::class);
});

it('answers with the users as the reader read them, whatever the caller may see', function () {
    $page = new Page($this->views, new Pagination(1, 20, 2));
    $this->reader->shouldReceive('search')->twice()->andReturn($page);

    expect(($this->listUsers)(new ListUsersQuery()))->toBe($page)
        ->and(($this->listUsers)(new ListUsersQuery(withEmail: true)))->toBe($page);
});

it('keeps the pagination the reader answered with', function () {
    $pagination = new Pagination(2, 2, 7);
    $this->reader->shouldReceive('search')->once()->andReturn(new Page($this->views, $pagination));

    $page = ($this->listUsers)(new ListUsersQuery(page: new PageRequest(2, 2)));

    expect($page->pagination())->toBe($pagination)
        ->and($page->total())->toBe(7)
        ->and($page->count())->toBe(2);
});

it('answers an empty page when there are no users', function () {
    $this->reader->shouldReceive('search')->once()->andReturn(new Page([], new Pagination(1, 20, 0)));

    $page = ($this->listUsers)(new ListUsersQuery(new UserFilter('nobody')));

    expect($page->items())->toBe([])
        ->and($page->total())->toBe(0);
});