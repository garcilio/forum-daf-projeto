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
use App\Domain\Identity\User\PlainPassword;
use LogicException;
use ReflectionMethod;
use SensitiveParameter;

arch('it is immutable')
    ->expect(PlainPassword::class)
    ->toBeFinal()
    ->toBeReadonly();

it('created from string', function () {
    $password = PlainPassword::fromString('password');

    expect($password)->toBeInstanceOf(PlainPassword::class)
    ->and($password->reveal())->toBe('password');
});

it('does not reveal the value in var_dump', function () {
    $password = PlainPassword::fromString('a-long-password');

    ob_start();
    var_dump($password);
    $output = ob_get_clean();

    expect($output)->not->toContain('a-long-password')
        ->and($output)->toContain('********');
});

it('cannot be serialized', function () {
    serialize(PlainPassword::fromString('a-long-password'));
})->throws(LogicException::class);

it('marks constructor argument as sensitive', function () {
    $constructor = (new \ReflectionClass(PlainPassword::class))->getConstructor();

    expect($constructor)->not->toBeNull()
        ->and($constructor->getParameters()[0]->getAttributes(SensitiveParameter::class))
        ->toHaveCount(1);
});

it('marks factory method param as sensitive', function () {
    $method = new ReflectionMethod(PlainPassword::class, 'fromString');

    expect($method->getParameters()[0]->getAttributes(SensitiveParameter::class))
        ->toHaveCount(1);
});

it('fails when password is shorter than the minimum', function () {
    expect(fn () => PlainPassword::fromString(str_repeat('a', PlainPassword::MIN - 1)))
        ->toThrow(InvalidPassword::class);
});

it('accepts passwords with exactly the minimum length', function () {
    expect(PlainPassword::fromString(str_repeat('a', PlainPassword::MIN)))
        ->toBeInstanceOf(PlainPassword::class);
});

it('counts the minimum length in characters, not bytes', function () {
    // 4 characters, 8 bytes
    expect(fn () => PlainPassword::fromString('éééé'))->toThrow(InvalidPassword::class);
});

it('fails when password is too long', function () {
    expect(fn () => PlainPassword::fromString(str_repeat('a', 4097)))->toThrow(InvalidPassword::class);
});

it('accepts passwords with exactly 4096 characters', function () {
    expect(PlainPassword::fromString(str_repeat('a', 4096)))
        ->toBeInstanceOf(PlainPassword::class);
});
