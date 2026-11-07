<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Persistence\Doctrine\Type;

use App\Domain\Identity\User\HashedPassword;
use App\Infrastructure\Persistence\Doctrine\Type\HashedPasswordType;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Exception\InvalidType;
use Doctrine\DBAL\Types\Exception\ValueNotConvertible;
use Mockery;

beforeEach(function () {
    $this->platform = Mockery::mock(AbstractPlatform::class);
    $this->type = new HashedPasswordType();
});

afterEach(fn () => Mockery::close());

it('declares a varchar(255) column by default', function () {
    $this->platform->shouldReceive('getStringTypeDeclarationSQL')
        ->once()
        ->with(['length' => 255])
        ->andReturn('VARCHAR(255)');

    expect($this->type->getSQLDeclaration([], $this->platform))->toBe('VARCHAR(255)');
});

it('keeps an explicit column length', function () {
    $this->platform->shouldReceive('getStringTypeDeclarationSQL')
        ->once()
        ->with(['length' => 100])
        ->andReturn('VARCHAR(100)');

    expect($this->type->getSQLDeclaration(['length' => 100], $this->platform))->toBe('VARCHAR(100)');
});

it('converts a hashed password to its database value', function () {
    $password = HashedPassword::fromHash('hashed-password');

    expect($this->type->convertToDatabaseValue($password, $this->platform))->toBe('hashed-password');
});

it('converts null to a null database value', function () {
    expect($this->type->convertToDatabaseValue(null, $this->platform))->toBeNull();
});

it('refuses to convert a value that is not a hashed password to a database value', function () {
    $this->type->convertToDatabaseValue('hashed-password', $this->platform);
})->throws(InvalidType::class);

it('converts a database value to a hashed password', function () {
    $converted = $this->type->convertToPHPValue('hashed-password', $this->platform);

    expect($converted)->toBeInstanceOf(HashedPassword::class)
        ->and($converted->value())->toBe('hashed-password');
});

it('converts a null database value to null', function () {
    expect($this->type->convertToPHPValue(null, $this->platform))->toBeNull();
});

it('keeps a value that is already a hashed password', function () {
    $password = HashedPassword::fromHash('hashed-password');

    expect($this->type->convertToPHPValue($password, $this->platform))->toBe($password);
});

it('refuses an empty or non string database value', function (mixed $value) {
    $this->type->convertToPHPValue($value, $this->platform);
})->throws(ValueNotConvertible::class)->with([
    'empty' => [''],
    'integer' => [123],
    'array' => [['not', 'a', 'string']],
]);
