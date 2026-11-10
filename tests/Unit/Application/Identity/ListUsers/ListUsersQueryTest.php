<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Application\Identity\ListUsers;

use App\Application\Identity\ListUsers\ListUsersQuery;
use App\Application\Identity\ListUsers\UserFilter;
use App\Application\Shared\PageRequest;

arch('it is immutable')
    ->expect(ListUsersQuery::class)
    ->toBeFinal()
    ->toBeReadonly();

it('asks for the first page of every user, without the email addresses, by default', function () {
    $query = new ListUsersQuery();

    expect($query->filter->text)->toBeNull()
        ->and($query->filter->admin)->toBeNull()
        ->and($query->filter->banned)->toBeNull()
        ->and($query->page->number)->toBe(1)
        ->and($query->page->size)->toBe(PageRequest::DEFAULT_SIZE)
        ->and($query->withEmail)->toBeFalse();
});

it('keeps the filter, the page and whether the email addresses may be seen', function () {
    $filter = new UserFilter('john', admin: true);
    $page = new PageRequest(2, 5);

    $query = new ListUsersQuery($filter, $page, withEmail: true);

    expect($query->filter)->toBe($filter)
        ->and($query->page)->toBe($page)
        ->and($query->withEmail)->toBeTrue();
});
