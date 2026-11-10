<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Application\Identity\ListUsers;

use App\Application\Exception\SortNotAllowed;
use App\Application\Identity\ListUsers\ListUsersQuery;
use App\Application\Identity\ListUsers\UserFilter;
use App\Application\Identity\ListUsers\UserSortField;
use App\Application\Shared\PageRequest;
use App\Application\Shared\Sort;
use App\Application\Shared\SortDirection;
use App\Application\Shared\SortKey;
use InvalidArgumentException;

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

enum OtherListField: string
{
    case Name = 'name';
}

it('sorts by the names, from A to Z, by default', function () {
    $query = new ListUsersQuery();

    expect($query->sort->keys())->toHaveCount(1)
        ->and($query->sort->keys()[0]->field)->toBe(UserSortField::Name)
        ->and($query->sort->keys()[0]->direction)->toBe(SortDirection::Ascending);
});

it('keeps the sort it is asked for', function () {
    $sort = Sort::by(UserSortField::Name, SortDirection::Descending);

    expect((new ListUsersQuery(sort: $sort))->sort)->toBe($sort);
});

it('can be sorted by the email addresses for a caller that may see them', function () {
    $sort = new Sort(new SortKey(UserSortField::Email, SortDirection::Descending), new SortKey(UserSortField::Name));

    expect((new ListUsersQuery(withEmail: true, sort: $sort))->sort)->toBe($sort);
});

it('cannot be sorted by the email addresses for a caller that may not see them', function () {
    expect(fn () => new ListUsersQuery(sort: Sort::by(UserSortField::Email)))
        ->toThrow(SortNotAllowed::class)
        ->and(fn () => new ListUsersQuery(sort: new Sort(new SortKey(UserSortField::Name), new SortKey(UserSortField::Email))))
        ->toThrow(SortNotAllowed::class);
});

it('says the field the caller may not sort by', function () {
    try {
        new ListUsersQuery(sort: Sort::by(UserSortField::Email, SortDirection::Descending));
    } catch (SortNotAllowed $error) {
        expect($error->meta())->toBe(['field' => 'email']);

        return;
    }

    $this->fail('The sort by the email addresses should have been refused.');
});

it('cannot be sorted by what is not a field of the list of users', function () {
    expect(fn () => new ListUsersQuery(sort: Sort::by(OtherListField::Name)))
        ->toThrow(InvalidArgumentException::class);
});
