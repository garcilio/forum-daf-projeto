<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Identity\User;

use App\Domain\Identity\Exception\InvalidEmailAddress;
use App\Domain\Identity\User\Email;
use App\Domain\Shared\Equatable;
use JsonSerializable;
use stdClass;
use Stringable;

arch('it is immutable')
    ->expect(Email::class)
    ->toBeFinal()
    ->toBeReadonly();

it('holds an email address', function () {
    $emailAddress = 'test@example.com';
    $email = Email::fromString($emailAddress);

    expect($email)->toBeInstanceOf(Email::class)
        ->and($email->value())->toBe($emailAddress);
});

it('accepts well formed addresses', function (string $address) {
    expect(Email::fromString($address)->value())->toBe($address);
})->with([
    'plain' => 'user@example.com',
    'tag' => 'first.last+tag@sub.example.co.pt',
    'longest local part' => str_repeat('a', 64) . '@example.com',
]);

it('throws an exception when the email address is invalid', function (string $address) {
    expect(fn () => Email::fromString($address))->toThrow(InvalidEmailAddress::class);
})->with([
    'no at sign' => 'invalid-email',
    'empty' => '',
    'consecutive dots' => 'a..b@example.com',
    'leading dot' => '.a@example.com',
    'trailing dot' => 'a.@example.com',
    'domain without dot' => 'a@localhost',
    'domain with consecutive dots' => 'a@example..com',
    'trailing newline' => "a@example.com\n",
    'white space' => 'a b@example.com',
    'local part too long' => str_repeat('a', 65) . '@example.com',
    'address too long' => 'a@' . implode('.', array_fill(0, 4, str_repeat('b', 63))) . '.com',
    'non ascii' => 'ñ@example.com',
]);

it('normalizes the address to lower case', function () {
    $email = Email::fromString('John.Doe@Example.COM');

    expect($email->value())->toBe('john.doe@example.com');
});

it('can be converted to string', function () {
    $emailAddress = 'test@example.com';
    $email = Email::fromString($emailAddress);

    expect($email)->toBeInstanceOf(Stringable::class)
        ->and((string) $email)->toBe($emailAddress);
});

it('can be converted to JSON', function () {
    $emailAddress = 'test@example.com';
    $email = Email::fromString($emailAddress);

    expect($email)->toBeInstanceOf(JsonSerializable::class)
        ->and(json_encode($email))->toBe('"' . $emailAddress . '"');
});

it('can be compared for equality', function () {
    $email = Email::fromString('test@example.com');

    expect($email)->toBeInstanceOf(Equatable::class)
        ->and($email->equalsTo(Email::fromString('test@example.com')))->toBeTrue()
        ->and($email->equalsTo(Email::fromString('different@example.com')))->toBeFalse();
});

it('ignores the case when compared for equality', function () {
    $email = Email::fromString('John@Example.com');

    expect($email->equalsTo(Email::fromString('john@example.COM')))->toBeTrue();
});

it('is not equal to an object of another type', function () {
    $email = Email::fromString('test@example.com');

    expect($email->equalsTo(new stdClass()))->toBeFalse();
});
