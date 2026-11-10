<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Http\Api\Users;

use App\Infrastructure\Http\Api\Users\UserFilterParameters;

arch('it is immutable')
    ->expect(UserFilterParameters::class)
    ->toBeFinal()
    ->toBeReadonly();

it('asks for nothing when there is nothing in the query string', function () {
    $parameters = new UserFilterParameters();

    expect($parameters->toFilter()->text)->toBeNull()
        ->and($parameters->toFilter()->admin)->toBeNull()
        ->and($parameters->toFilter()->banned)->toBeNull()
        ->and($parameters->toQuery())->toBe([]);
});

it('is the filter it asks for', function () {
    $filter = (new UserFilterParameters('john', true, false))->toFilter();

    expect($filter->text)->toBe('john')
        ->and($filter->admin)->toBeTrue()
        ->and($filter->banned)->toBeFalse();
});

it('keeps in the query only what was asked for, with the flags as true and false', function () {
    expect((new UserFilterParameters('john', true, false))->toQuery())
        ->toBe(['text' => 'john', 'admin' => 'true', 'banned' => 'false'])
        ->and((new UserFilterParameters(admin: false))->toQuery())->toBe(['admin' => 'false'])
        ->and((new UserFilterParameters(banned: true))->toQuery())->toBe(['banned' => 'true']);
});

it('keeps the text as the filter reads it, and leaves blank text out', function () {
    expect((new UserFilterParameters('  john '))->toQuery())->toBe(['text' => 'john'])
        ->and((new UserFilterParameters('   '))->toQuery())->toBe([]);
});