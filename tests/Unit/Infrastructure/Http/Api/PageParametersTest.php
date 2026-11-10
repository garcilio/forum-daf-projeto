<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Http\Api;

use App\Application\Shared\PageRequest;
use App\Infrastructure\Http\Api\PageParameters;

arch('it is immutable')
    ->expect(PageParameters::class)
    ->toBeFinal()
    ->toBeReadonly();

it('asks for the first page, of the default size, when there is nothing in the query string', function () {
    $parameters = new PageParameters();

    expect($parameters->number)->toBe(1)
        ->and($parameters->size)->toBe(PageRequest::DEFAULT_SIZE);
});

it('is the page request it asks for', function () {
    $request = (new PageParameters(3, 50))->toRequest();

    expect($request)->toBeInstanceOf(PageRequest::class)
        ->and($request->number)->toBe(3)
        ->and($request->size)->toBe(50);
});