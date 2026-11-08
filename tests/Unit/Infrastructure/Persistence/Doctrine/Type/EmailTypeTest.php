<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Persistence\Doctrine\Type;

use App\Domain\Identity\User\Email;
use App\Infrastructure\Persistence\Doctrine\Type\EmailType;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Exception\InvalidType;
use Doctrine\DBAL\Types\Exception\ValueNotConvertible;
use Mockery;

beforeEach(function () {
    $this->platform = Mockery::mock(AbstractPlatform::class);
    $this->type = new EmailType();
});

afterEach(fn () => Mockery::close());

it('declares a varchar column as long as the longest address by default', function () {
    $this->platform->shouldReceive('getStringTypeDeclarationSQL')
        ->once()
        ->with(['length' => Email::MAX_LENGTH])
        ->andReturn('VARCHAR(254)');

    expect($this->type->getSQLDeclaration([], $this->platform))->toBe('VARCHAR(254)');
});

it('keeps an explicit column length', function () {
    $this->platform->shouldReceive('getStringTypeDeclarationSQL')
        ->once()
        ->with(['length' => 100])
        ->andReturn('VARCHAR(100)');

    expect($this->type->getSQLDeclaration(['length' => 100], $this->platform))->toBe('VARCHAR(100)');
});

it('converts an email to its database value', function () {
    $email = Email::fromString('john.doe@example.com');

    expect($this->type->convertToDatabaseValue($email, $this->platform))->toBe('john.doe@example.com');
});

it('converts null to a null database value', function () {
    expect($this->type->convertToDatabaseValue(null, $this->platform))->toBeNull();
});

it('refuses to convert a value that is not an email to a database value', function () {
    $this->type->convertToDatabaseValue('john.doe@example.com', $this->platform);
})->throws(InvalidType::class);

it('converts a database value to an email', function () {
    $converted = $this->type->convertToPHPValue('john.doe@example.com', $this->platform);

    expect($converted)->toBeInstanceOf(Email::class)
        ->and($converted->value())->toBe('john.doe@example.com');
});

it('converts a null database value to null', function () {
    expect($this->type->convertToPHPValue(null, $this->platform))->toBeNull();
});

it('keeps a value that is already an email', function () {
    $email = Email::fromString('john.doe@example.com');

    expect($this->type->convertToPHPValue($email, $this->platform))->toBe($email);
});

it('refuses a database value that is not a valid email', function (mixed $value) {
    $this->type->convertToPHPValue($value, $this->platform);
})->throws(ValueNotConvertible::class)->with([
    'not an email' => ['not an email'],
    'integer' => [123],
    'array' => [['not', 'a', 'string']],
]);
