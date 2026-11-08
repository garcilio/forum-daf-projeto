<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Identity\User;

use App\Domain\Identity\Exception\InvalidPassword;
use App\Domain\Identity\User\HashedPassword;
use JsonSerializable;
use Stringable;

arch('it is immutable')
    ->expect(HashedPassword::class)
    ->toBeFinal()
    ->toBeReadonly();

it('holds a password hash', function () {
    $hash = 'hashed-password';
    $password = HashedPassword::fromHash($hash);

    expect($password->value())->toBe($hash);
});

it('cannot be cast to string nor serialized as json', function () {
    $password = HashedPassword::fromHash('hashed-password');

    expect($password)->not->toBeInstanceOf(Stringable::class)
        ->and($password)->not->toBeInstanceOf(JsonSerializable::class);
});

it('rejects an empty hash', function () {
    HashedPassword::fromHash('');
})->throws(InvalidPassword::class);
