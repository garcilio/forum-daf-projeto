<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Application\Shared;

use App\Application\Shared\PageRequest;
use App\Application\Shared\Pagination;
use InvalidArgumentException;

arch('it is immutable')
    ->expect(Pagination::class)
    ->toBeFinal()
    ->toBeReadonly();

it('is created for the page that was asked for', function () {
    $pagination = Pagination::of(new PageRequest(3, 10), 45);

    expect($pagination->number)->toBe(3)
        ->and($pagination->size)->toBe(10)
        ->and($pagination->total)->toBe(45);
});

it('counts the pages of the whole list', function (int $total, int $size, int $pages) {
    expect((new Pagination(1, $size, $total))->pages())->toBe($pages);
})->with([
    'an empty list' => [0, 10, 0],
    'less than a page' => [3, 10, 1],
    'exactly a page' => [10, 10, 1],
    'a page and one more item' => [11, 10, 2],
    'many pages' => [45, 10, 5],
]);

it('has the first page and, at least, one last page', function () {
    $empty = new Pagination(1, 10, 0);
    $some = new Pagination(1, 10, 45);

    expect($empty->first())->toBe(1)
        ->and($empty->last())->toBe(1)
        ->and($some->first())->toBe(1)
        ->and($some->last())->toBe(5);
});

it('knows the page before and the page after', function (int $number, int $total, ?int $previous, ?int $next) {
    $pagination = new Pagination($number, 10, $total);

    expect($pagination->previous())->toBe($previous)
        ->and($pagination->next())->toBe($next);
})->with([
    'the first of many pages' => [1, 45, null, 2],
    'a page in the middle' => [3, 45, 2, 4],
    'the last page' => [5, 45, 4, null],
    'the only page' => [1, 5, null, null],
    'an empty list' => [1, 0, null, null],
    'a page after the last points back to the last' => [9, 45, 5, null],
    'the page right after the last' => [6, 45, 5, null],
]);

it('is not a pagination of pages before the first, of no items, or of a negative total', function (int $number, int $size, int $total) {
    expect(fn () => new Pagination($number, $size, $total))->toThrow(InvalidArgumentException::class);
})->with([
    'page zero' => [0, 10, 5],
    'size zero' => [1, 0, 5],
    'negative total' => [1, 10, -1],
]);