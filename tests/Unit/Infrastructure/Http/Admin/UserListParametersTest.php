<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Http\Admin;

use App\Infrastructure\Http\Admin\UserListParameters;

it('asks for every user by default', function () {
    $filter = (new UserListParameters())->toFilter();

    expect($filter->admin)->toBeNull()
        ->and($filter->banned)->toBeNull()
        ->and($filter->text)->toBeNull();
});

it('narrows the list down to the admins or the banned', function () {
    $admins = (new UserListParameters(UserListParameters::ADMINS))->toFilter();
    $banned = (new UserListParameters(UserListParameters::BANNED))->toFilter();

    expect($admins->admin)->toBeTrue()
        ->and($admins->banned)->toBeNull()
        ->and($banned->banned)->toBeTrue()
        ->and($banned->admin)->toBeNull();
});

it('searches by the text', function () {
    expect((new UserListParameters(q: '  carol '))->toFilter()->text)->toBe('carol');
});
