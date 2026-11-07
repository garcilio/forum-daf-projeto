<?php
/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Tests\Unit\Domain\Identity\User;

use App\Domain\Identity\User\UserId;
use App\Domain\Shared\Equatable;
use App\Domain\Shared\Exception\InvalidAggregateIdentifier;
use JsonSerializable;
use Ramsey\Uuid\Uuid;
use Stringable;

arch('it is immutable')
    ->expect(UserId::class)
    ->toBeFinal()
    ->toBeReadonly();

it('holds an uuid', function () {
    $userId = UserId::generate();
    expect($userId)->toBeInstanceOf(UserId::class)
        ->and(Uuid::isValid($userId->value()))->toBeTrue();
});

it('can be created form an UUID string', function () {
    $userId = UserId::fromString(Uuid::uuid4()->toString());
    expect($userId)->toBeInstanceOf(UserId::class);
});

it('throws an exception when the value is not a valid UUID', function () {
    expect(fn() => UserId::fromString('invalid UUID string'))->toThrow(InvalidAggregateIdentifier::class);
});

it('can be compareded to another object for equality', function () {
    $userId = UserId::generate();
    $otherUserId = UserId::generate();

    expect($userId)->toBeInstanceOf(Equatable::class)
        ->and($userId->equalsTo($otherUserId))->toBeFalse()
        ->and(UserId::fromString($userId->value())->equalsTo($userId))->toBeTrue();
});

it('can be concerted to string', function () {
    $userId = UserId::generate();
    expect($userId)->toBeInstanceOf(Stringable::class)
        ->and((string) $userId)->toBeString();
});

it('can be converted to json', function () {
    $userId = UserId::generate();
    expect(json_encode($userId))->toBeString()
        ->and($userId)->toBeInstanceOf(JsonSerializable::class);
});
