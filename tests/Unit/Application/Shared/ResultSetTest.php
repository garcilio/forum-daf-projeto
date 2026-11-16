<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Application\Shared;

use App\Application\Shared\ResultSet;
use ArrayIterator;
use Countable;
use Generator;
use IteratorAggregate;

arch('it is immutable')
    ->expect(ResultSet::class)
    ->toBeReadonly();

it('is a list that can be counted and iterated', function () {
    $set = new ResultSet(['a', 'b', 'c']);

    expect($set)->toBeInstanceOf(IteratorAggregate::class)
        ->toBeInstanceOf(Countable::class)
        ->and($set->getIterator())->toBeInstanceOf(ArrayIterator::class)
        ->and(iterator_to_array($set))->toBe(['a', 'b', 'c'])
        ->and(count($set))->toBe(3);
});

it('counts the items it holds', function () {
    expect((new ResultSet([]))->count())->toBe(0)
        ->and((new ResultSet([1, 2]))->count())->toBe(2);
});

it('keeps the items as a list, whatever the keys it was given', function () {
    $set = new ResultSet(['x' => 'a', 7 => 'b']);

    expect($set->items())->toBe(['a', 'b']);
});

it('takes any iterable', function () {
    $generator = (function (): Generator {
        yield 'k' => 1;
        yield 'k' => 2;
    })();

    expect((new ResultSet($generator))->items())->toBe([1, 2]);
});

it('applies a function to every item, in the same order, into a new set', function () {
    $set = new ResultSet([1, 2, 3]);

    $mapped = $set->map(static fn (int $number): string => str_repeat('x', $number));

    expect($mapped)->toBeInstanceOf(ResultSet::class)
        ->and($mapped->items())->toBe(['x', 'xx', 'xxx'])
        ->and($set->items())->toBe([1, 2, 3]);
});