<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Security;

use App\Infrastructure\Security\SecurityUser;
use App\Infrastructure\Security\SignedInUserRefresher;
use Mockery;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

afterEach(fn () => Mockery::close());

it('signs the user in again with what is stored now', function () {
    $user = new SecurityUser('id', 'Jane', 'new@example.com', 'hash', ['ROLE_ADMIN']);
    $users = Mockery::mock(UserProviderInterface::class);
    $tokens = Mockery::mock(TokenStorageInterface::class);
    $users->shouldReceive('loadUserByIdentifier')->once()->with('new@example.com')->andReturn($user);
    $tokens->shouldReceive('setToken')->once()->with(Mockery::on(
        fn (TokenInterface $token) => $token->getUser() === $user
            && $token->getRoleNames() === ['ROLE_ADMIN', 'ROLE_USER'],
    ));

    (new SignedInUserRefresher($users, $tokens))('new@example.com');
});
