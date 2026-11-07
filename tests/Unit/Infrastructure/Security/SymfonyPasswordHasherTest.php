<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Security;

use App\Domain\Identity\User\HashedPassword;
use App\Domain\Identity\User\PasswordHasher;
use App\Domain\Identity\User\PlainPassword;
use App\Infrastructure\Security\SymfonyPasswordHasher;
use Mockery;
use Mockery\MockInterface;
use Symfony\Component\PasswordHasher\PasswordHasherInterface;

afterEach(fn () => Mockery::close());

/**
 * @return array{0: SymfonyPasswordHasher, 1: MockInterface&PasswordHasherInterface}
 */
function hasherWithMock(): array
{
    $sfHasher = Mockery::mock(PasswordHasherInterface::class);

    return [new SymfonyPasswordHasher($sfHasher), $sfHasher];
}

it('implements the PasswordHasher port', function () {
    [$hasher] = hasherWithMock();

    expect($hasher)->toBeInstanceOf(PasswordHasher::class);
});

it('delegates hashing to the injected hasher with the revealed plain password', function () {
    [$hasher, $sfHasher] = hasherWithMock();
    $plain = PlainPassword::fromString('plain-user-password');

    $sfHasher->shouldReceive('hash')
        ->once()
        ->with('plain-user-password')
        ->andReturn('hashed');

    $hashed = $hasher->hash($plain);

    expect($hashed)->toBeInstanceOf(HashedPassword::class)
        ->and($hashed->value())->toBe('hashed');
});

it('delegates verification to the injected hasher', function (bool $expected) {
    [$hasher, $sfHasher] = hasherWithMock();
    $plain = PlainPassword::fromString('plain-user-password');
    $hashed = HashedPassword::fromHash('hashed');

    $sfHasher->shouldReceive('verify')
        ->once()
        ->with('hashed', 'plain-user-password')
        ->andReturn($expected);

    expect($hasher->verify($hashed, $plain))->toBe($expected);
})->with([true, false]);

it('delegates the rehash check to the injected hasher', function (bool $expected) {
    [$hasher, $sfHasher] = hasherWithMock();
    $hashed = HashedPassword::fromHash('hashed');

    $sfHasher->shouldReceive('needsRehash')
        ->once()
        ->with('hashed')
        ->andReturn($expected);

    expect($hasher->needsRehash($hashed))->toBe($expected);
})->with([true, false]);
