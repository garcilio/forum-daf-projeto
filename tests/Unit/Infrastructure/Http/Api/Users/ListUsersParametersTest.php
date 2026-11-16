<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Http\Api\Users;

use App\Application\Identity\ListUsers\UserSortField;
use App\Application\Shared\SortDirection;
use App\Infrastructure\Http\Api\PageParameters;
use App\Infrastructure\Http\Api\Users\ListUsersParameters;
use App\Infrastructure\Http\Api\Users\UserFilterParameters;

arch('it is immutable')
    ->expect(ListUsersParameters::class)
    ->toBeFinal()
    ->toBeReadonly();

it('asks for the first page of every user when there is nothing in the query string', function () {
    $parameters = new ListUsersParameters();

    expect($parameters->filter)->toEqual(new UserFilterParameters())
        ->and($parameters->page)->toEqual(new PageParameters())
        ->and($parameters->toQuery())->toBe([]);
});

it('keeps the filter that was asked for in the query, and nothing of the page', function () {
    $parameters = new ListUsersParameters(new UserFilterParameters('john', admin: true), new PageParameters(2, 5));

    expect($parameters->toQuery())->toBe(['filter' => ['text' => 'john', 'admin' => 'true']]);
});

it('asks for no sort, and leaves the choice to the list, when there is none in the query string', function (?string $sort) {
    expect((new ListUsersParameters(sort: $sort))->toSort())->toBeNull();
})->with(['nothing' => [null], 'nothing but blank' => ['  ']]);

it('is the sort it asks for', function () {
    $sort = (new ListUsersParameters(sort: '-email,name'))->toSort();

    expect(count($sort))->toBe(2)
        ->and($sort->keys()[0]->field)->toBe(UserSortField::Email)
        ->and($sort->keys()[0]->direction)->toBe(SortDirection::Descending)
        ->and($sort->keys()[1]->field)->toBe(UserSortField::Name)
        ->and($sort->keys()[1]->direction)->toBe(SortDirection::Ascending);
});

it('keeps the sort in the query, written without spaces, after the filter', function () {
    $parameters = new ListUsersParameters(
        new UserFilterParameters('john'),
        new PageParameters(2, 5),
        ' -name , email ',
    );

    expect($parameters->toQuery())->toBe(['filter' => ['text' => 'john'], 'sort' => '-name,email'])
        ->and(array_keys($parameters->toQuery()))->toBe(['filter', 'sort']);
});

it('keeps only the sort in the query when there is no filter', function () {
    expect((new ListUsersParameters(sort: 'name'))->toQuery())->toBe(['sort' => 'name'])
        ->and((new ListUsersParameters(sort: '  '))->toQuery())->toBe([]);
});
