<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Application\Identity\ListUsers;

use App\Application\Identity\ListUsers\UserFilter;

arch('it is immutable')
    ->expect(UserFilter::class)
    ->toBeFinal()
    ->toBeReadonly();

it('does not narrow anything down by default', function () {
    $filter = new UserFilter();

    expect($filter->text)->toBeNull()
        ->and($filter->admin)->toBeNull()
        ->and($filter->banned)->toBeNull();
});

it('keeps what it is asked to narrow the users down by', function () {
    $filter = new UserFilter('john', admin: true, banned: false);

    expect($filter->text)->toBe('john')
        ->and($filter->admin)->toBeTrue()
        ->and($filter->banned)->toBeFalse();
});

it('trims the text', function () {
    expect((new UserFilter("  john doe \n"))->text)->toBe('john doe');
});

it('takes blank text as no text at all', function (string $text) {
    expect((new UserFilter($text))->text)->toBeNull();
})->with(['', '   ', "\t\n"]);