<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Functional\Infrastructure\Http\Admin;

use App\Application\DomainEventDispatcher;
use App\Application\Exception\UniqueConstraintViolation;
use App\Application\Identity\BanUser\BanUserHandler;
use App\Application\Identity\GetUser\GetUser;
use App\Application\Identity\UpdateUserDetails\UpdateUserDetailsHandler;
use App\Application\Identity\UserPromotion\DemoteUserHandler;
use App\Application\Identity\UserPromotion\PromoteUserHandler;
use App\Application\Transaction;
use App\Domain\Identity\User;
use App\Domain\Identity\User\Banishment;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\HashedPassword;
use App\Domain\Identity\User\UserId;
use App\Domain\Identity\UserRepository;
use App\Domain\Shared\Exception\EntityNotFound;
use App\Infrastructure\Security\SecurityUser;
use App\Infrastructure\Security\SecurityUserProvider;
use DateTimeImmutable;
use Mockery;
use Mockery\MockInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

/*
 * What the functional tests of the edit page of a user share: a browser signed in with the
 * given roles, on a repository that has one user to edit. Load it with require_once.
 */

/**
 * Signs in a user with the given roles and makes the page work on a repository that has one
 * user to edit, and on a transaction that runs the operation or fails with the given error.
 *
 * @param list<string> $roles
 * @param bool $targetIsAdmin Whether the user to edit is an admin.
 * @param bool $editMyself Whether the user to edit is the one signed in.
 * @param bool $targetIsBanned Whether the user to edit is banned, since 12 November 2026.
 * @param string $banReason Why the user to edit is banned, when it is.
 *
 * @return array{UserId, User&MockInterface, UserRepository&MockInterface}
 */
function editBrowser(
    KernelBrowser $browser,
    array $roles,
    ?UniqueConstraintViolation $violation = null,
    bool $targetIsAdmin = false,
    bool $editMyself = false,
    bool $targetIsBanned = false,
    string $banReason = 'Spamming the forum',
): array
{
    $browser->disableReboot();

    $me = UserId::generate();
    $browser->loginUser(new SecurityUser($me->value(), 'Me', 'me@example.com', 'hash', $roles));

    $admin = Mockery::mock(User::class);
    $admin->shouldReceive('userId')->andReturn($me);
    $admin->shouldReceive('name')->andReturn('Me');
    $admin->shouldReceive('email')->andReturn(Email::fromString('me@example.com'));
    $admin->shouldReceive('password')->andReturn(HashedPassword::fromHash('hash'));
    $admin->shouldReceive('isAdmin')->andReturn(in_array('ROLE_ADMIN', $roles, true));
    $admin->shouldReceive('isBanned')->andReturn(false);

    $targetId = $editMyself ? $me : UserId::generate();
    $target = $editMyself ? $admin : Mockery::mock(User::class);
    if (!$editMyself) {
        $target->shouldReceive('userId')->andReturn($targetId);
        $target->shouldReceive('name')->andReturn('Alice');
        $target->shouldReceive('email')->andReturn(Email::fromString('alice@example.com'));
        $target->shouldReceive('isAdmin')->andReturn($targetIsAdmin);
        $target->shouldReceive('isBanned')->andReturn($targetIsBanned);
        $target->shouldReceive('banishment')->andReturn($targetIsBanned ? Banishment::withReason(
            $banReason,
            new DateTimeImmutable('2026-11-12T13:19:33+00:00'),
        ) : null);
    }

    $users = Mockery::mock(UserRepository::class);
    $users->shouldReceive('findById')->andReturnUsing(
        fn (UserId $id) => match (true) {
            $id->equalsTo($me) => $admin,
            $id->equalsTo($targetId) => $target,
            default => null,
        },
    );
    $users->shouldReceive('findByEmail')->andReturn($admin);
    $users->shouldReceive('withUserId')->andReturnUsing(
        fn (UserId $id) => $id->equalsTo($targetId) ? $target : throw new EntityNotFound('user', $id->value()),
    );

    $transaction = Mockery::mock(Transaction::class);
    if ($violation === null) {
        $transaction->shouldReceive('run')->andReturnUsing(fn (callable $operation) => $operation());
    } else {
        $transaction->shouldReceive('run')->andThrow($violation);
    }

    $dispatcher = Mockery::mock(DomainEventDispatcher::class);
    $dispatcher->shouldReceive('dispatchEventsFrom');

    $container = $browser->getContainer();
    $container->set(SecurityUserProvider::class, new SecurityUserProvider($users));
    $container->set(GetUser::class, new GetUser($users));
    $container->set(UpdateUserDetailsHandler::class, new UpdateUserDetailsHandler($users, $transaction, $dispatcher));
    $container->set(PromoteUserHandler::class, new PromoteUserHandler($users, $transaction, $dispatcher));
    $container->set(DemoteUserHandler::class, new DemoteUserHandler($users, $transaction, $dispatcher));
    $container->set(BanUserHandler::class, new BanUserHandler($users, $transaction, $dispatcher));

    return [$targetId, $target, $users];
}

/**
 * Gives the session of the browser a CSRF token, for the requests that are made by hand.
 *
 * @param string $tokenId The identifier of the token, as the page of the form asks for it.
 *
 * @return string The value to send as the token.
 */
function csrfToken(KernelBrowser $browser, string $tokenId): string
{
    $browser->request('GET', '/');

    $session = $browser->getRequest()->getSession();
    $session->set('_csrf/' . $tokenId, 'a-valid-token');
    $session->save();

    return 'a-valid-token';
}
