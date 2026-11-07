<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Persistence\Doctrine\Type;

use App\Domain\Identity\User\UserId;
use App\Infrastructure\Persistence\Doctrine\Type\UserIdType;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Exception\InvalidType;
use Doctrine\DBAL\Types\Exception\ValueNotConvertible;
use Mockery;

beforeEach(function () {
    $this->platform = Mockery::mock(AbstractPlatform::class);
    $this->type = new UserIdType();
});

afterEach(fn () => Mockery::close());

it('declares a guid column through the platform', function () {
    $this->platform->shouldReceive('getGuidTypeDeclarationSQL')->once()->with([])->andReturn('UUID');

    expect($this->type->getSQLDeclaration([], $this->platform))->toBe('UUID');
});

it('converts a user id to its database value', function () {
    $userId = UserId::generate();

    expect($this->type->convertToDatabaseValue($userId, $this->platform))->toBe($userId->value());
});

it('converts null to a null database value', function () {
    expect($this->type->convertToDatabaseValue(null, $this->platform))->toBeNull();
});

it('refuses to convert a value that is not a user id to a database value', function () {
    $this->type->convertToDatabaseValue('not-a-user-id-object', $this->platform);
})->throws(InvalidType::class);

it('converts a database value to a user id', function () {
    $userId = UserId::generate();
    $converted = $this->type->convertToPHPValue($userId->value(), $this->platform);

    expect($converted)->toBeInstanceOf(UserId::class)
        ->and($converted->equalsTo($userId))->toBeTrue();
});

it('converts a null database value to null', function () {
    expect($this->type->convertToPHPValue(null, $this->platform))->toBeNull();
});

it('keeps a value that is already a user id', function () {
    $userId = UserId::generate();

    expect($this->type->convertToPHPValue($userId, $this->platform))->toBe($userId);
});

it('refuses a database value that is not a valid uuid', function (mixed $value) {
    $this->type->convertToPHPValue($value, $this->platform);
})->throws(ValueNotConvertible::class)->with([
    'not a uuid' => ['not a uuid'],
    'integer' => [123],
    'array' => [['not', 'a', 'string']],
]);
