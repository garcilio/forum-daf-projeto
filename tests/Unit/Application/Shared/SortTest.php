<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Application\Shared;

use App\Application\Shared\Sort;
use App\Application\Shared\SortDirection;
use App\Application\Shared\SortKey;
use Countable;
use InvalidArgumentException;
use IteratorAggregate;

enum SortTestField: string
{
    case Name = 'name';
    case Email = 'email';
}

enum SortTestOtherField: string
{
    // The same case name as a field of SortTestField, in another list.
    case Name = 'name';
}

arch('it is immutable')
    ->expect(Sort::class)
    ->toBeFinal()
    ->toBeReadonly();

it('is a list of keys that can be counted and iterated', function () {
    $name = new SortKey(SortTestField::Name);
    $email = new SortKey(SortTestField::Email, SortDirection::Descending);

    $sort = new Sort($name, $email);

    expect($sort)->toBeInstanceOf(IteratorAggregate::class)
        ->toBeInstanceOf(Countable::class)
        ->and($sort->keys())->toBe([$name, $email])
        ->and(iterator_to_array($sort))->toBe([$name, $email])
        ->and(count($sort))->toBe(2);
});

it('can sort by nothing', function () {
    $sort = new Sort();

    expect($sort->keys())->toBe([])
        ->and(count($sort))->toBe(0);
});

it('is created for a single field, from A to Z unless it is told otherwise', function () {
    $ascending = Sort::by(SortTestField::Name);
    $descending = Sort::by(SortTestField::Name, SortDirection::Descending);

    expect($ascending->keys())->toHaveCount(1)
        ->and($ascending->keys()[0]->field)->toBe(SortTestField::Name)
        ->and($ascending->keys()[0]->direction)->toBe(SortDirection::Ascending)
        ->and($descending->keys()[0]->direction)->toBe(SortDirection::Descending);
});

it('tells whether it sorts by a field, in any direction', function () {
    $sort = new Sort(new SortKey(SortTestField::Name, SortDirection::Descending));

    expect($sort->has(SortTestField::Name))->toBeTrue()
        ->and($sort->has(SortTestField::Email))->toBeFalse();
});

it('does not take a field of another list for a field of its own', function () {
    $sort = Sort::by(SortTestField::Name);

    expect($sort->has(SortTestOtherField::Name))->toBeFalse();
});

it('does not sort by a field twice, whatever the direction', function () {
    expect(fn () => new Sort(new SortKey(SortTestField::Name), new SortKey(SortTestField::Name)))
        ->toThrow(InvalidArgumentException::class)
        ->and(fn () => new Sort(
            new SortKey(SortTestField::Name),
            new SortKey(SortTestField::Name, SortDirection::Descending),
        ))->toThrow(InvalidArgumentException::class);
});

it('sorts by fields of different lists that have the same name', function () {
    $sort = new Sort(new SortKey(SortTestField::Name), new SortKey(SortTestOtherField::Name));

    expect(count($sort))->toBe(2);
});