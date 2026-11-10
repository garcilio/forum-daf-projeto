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
use InvalidArgumentException;

arch('it is immutable')
    ->expect(PageRequest::class)
    ->toBeFinal()
    ->toBeReadonly();

it('asks for the first page of 20 items by default', function () {
    $request = new PageRequest();

    expect($request->number)->toBe(1)
        ->and($request->size)->toBe(PageRequest::DEFAULT_SIZE)
        ->and(PageRequest::DEFAULT_SIZE)->toBe(20);
});

it('knows how many items come before the page', function (int $number, int $size, int $offset) {
    expect((new PageRequest($number, $size))->offset())->toBe($offset);
})->with([
    'the first page' => [1, 20, 0],
    'the second page' => [2, 20, 20],
    'a smaller page' => [3, 5, 10],
    'the largest page' => [2, PageRequest::MAX_SIZE, PageRequest::MAX_SIZE],
]);

it('accepts the largest page size', function () {
    expect((new PageRequest(1, PageRequest::MAX_SIZE))->size)->toBe(100);
});

it('does not ask for a page before the first', function (int $number) {
    expect(fn () => new PageRequest($number))->toThrow(InvalidArgumentException::class);
})->with([0, -1]);

it('does not ask for pages of no items or above the maximum', function (int $size) {
    expect(fn () => new PageRequest(1, $size))->toThrow(InvalidArgumentException::class);
})->with([0, -1, PageRequest::MAX_SIZE + 1]);