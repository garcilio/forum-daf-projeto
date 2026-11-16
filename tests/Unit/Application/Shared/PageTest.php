<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Application\Shared;

use App\Application\Shared\Page;
use App\Application\Shared\Pagination;
use App\Application\Shared\ResultSet;
use InvalidArgumentException;

arch('it is immutable')
    ->expect(Page::class)
    ->toBeFinal()
    ->toBeReadonly();

it('is a result set', function () {
    expect(new Page(['a'], new Pagination(1, 10, 1)))->toBeInstanceOf(ResultSet::class);
});

it('counts the items of the page, and tells the total of the whole list apart', function () {
    $page = new Page(['a', 'b'], new Pagination(2, 2, 7));

    expect($page->count())->toBe(2)
        ->and(count($page))->toBe(2)
        ->and($page->total())->toBe(7)
        ->and($page->items())->toBe(['a', 'b']);
});

it('tells where it sits in the whole list', function () {
    $pagination = new Pagination(2, 2, 7);

    expect((new Page(['a', 'b'], $pagination))->pagination())->toBe($pagination);
});

it('applies a function to every item and stays where it was in the list', function () {
    $pagination = new Pagination(2, 3, 7);
    $page = new Page([1, 2, 3], $pagination);

    $mapped = $page->map(static fn (int $number): int => $number * 10);

    expect($mapped)->toBeInstanceOf(Page::class)
        ->and($mapped->items())->toBe([10, 20, 30])
        ->and($mapped->pagination())->toBe($pagination)
        ->and($mapped->total())->toBe(7)
        ->and($page->items())->toBe([1, 2, 3]);
});

it('can be empty, and still tell the total', function () {
    $page = new Page([], new Pagination(9, 5, 7));

    expect($page->count())->toBe(0)
        ->and($page->total())->toBe(7);
});

it('does not hold more items than its size', function () {
    expect(fn () => new Page(['a', 'b', 'c'], new Pagination(1, 2, 3)))->toThrow(InvalidArgumentException::class);
});