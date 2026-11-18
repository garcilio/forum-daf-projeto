<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Security;

use App\Infrastructure\Security\BannedUserChecker;
use App\Infrastructure\Security\SecurityUser;
use Mockery;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

arch('it is immutable')
    ->expect(BannedUserChecker::class)
    ->toBeFinal()
    ->toBeReadonly();

afterEach(fn () => Mockery::close());

it('is a user checker', function () {
    expect(new BannedUserChecker())->toBeInstanceOf(UserCheckerInterface::class);
});

it('refuses a banned user once the credentials are right, and says why', function () {
    $checker = new BannedUserChecker();
    $banned = new SecurityUser('id', 'John Doe', 'john.doe@example.com', 'hash', banned: true);

    try {
        $checker->checkPostAuth($banned);
        $error = null;
    } catch (CustomUserMessageAccountStatusException $error) {
    }

    expect($error)->toBeInstanceOf(CustomUserMessageAccountStatusException::class)
        ->and($error->getMessageKey())->toBe('This account was banned.');
});

it('lets a user that is not banned in', function () {
    $checker = new BannedUserChecker();

    $checker->checkPostAuth(new SecurityUser('id', 'John Doe', 'john.doe@example.com', 'hash'));
    $checker->checkPreAuth(new SecurityUser('id', 'John Doe', 'john.doe@example.com', 'hash'));

    expect(true)->toBeTrue();
});

it('does not say that an account is banned before the credentials are right', function () {
    $checker = new BannedUserChecker();
    $banned = new SecurityUser('id', 'John Doe', 'john.doe@example.com', 'hash', banned: true);

    // Whoever does not know the password must not learn that the account exists and is banned.
    $checker->checkPreAuth($banned);

    expect(true)->toBeTrue();
});

it('has nothing to say about users it does not know', function () {
    $checker = new BannedUserChecker();
    $other = Mockery::mock(UserInterface::class);

    $checker->checkPostAuth($other);
    $checker->checkPreAuth($other);

    expect(true)->toBeTrue();
});
