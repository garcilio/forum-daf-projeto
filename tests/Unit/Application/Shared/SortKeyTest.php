<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Application\Shared;

use App\Application\Shared\SortDirection;
use App\Application\Shared\SortKey;

enum SortKeyTestField: string
{
    case Name = 'name';
}

arch('it is immutable')
    ->expect(SortKey::class)
    ->toBeFinal()
    ->toBeReadonly();

it('sorts from A to Z unless it is told otherwise', function () {
    $key = new SortKey(SortKeyTestField::Name);

    expect($key->field)->toBe(SortKeyTestField::Name)
        ->and($key->direction)->toBe(SortDirection::Ascending);
});

it('keeps the field and the direction', function () {
    $key = new SortKey(SortKeyTestField::Name, SortDirection::Descending);

    expect($key->field)->toBe(SortKeyTestField::Name)
        ->and($key->direction)->toBe(SortDirection::Descending);
});

it('has two directions, with the values the API would use', function () {
    expect(SortDirection::Ascending->value)->toBe('asc')
        ->and(SortDirection::Descending->value)->toBe('desc')
        ->and(SortDirection::cases())->toHaveCount(2);
});