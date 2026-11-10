<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Http\Api\Users;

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
