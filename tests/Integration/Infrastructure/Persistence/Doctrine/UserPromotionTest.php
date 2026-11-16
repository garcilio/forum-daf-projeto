<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\Persistence\Doctrine;

use App\Application\DomainEventDispatcher;
use App\Application\Identity\UserPromotion\DemoteUserCommand;
use App\Application\Identity\UserPromotion\DemoteUserHandler;
use App\Application\Identity\UserPromotion\PromoteUserCommand;
use App\Application\Identity\UserPromotion\PromoteUserHandler;
use App\Domain\Identity\Event\UserDemoted;
use App\Domain\Identity\Event\UserPromoted;
use App\Domain\Identity\User;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\HashedPassword;
use App\Domain\Identity\User\UserId;
use App\Domain\Shared\Exception\EntityNotFound;
use App\Infrastructure\Persistence\Doctrine\DoctrineTransaction;
use App\Infrastructure\Persistence\Doctrine\DoctrineUserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

/**
 * Runs against the real "app_test" database: bin/console doctrine:database:create --env=test
 * and doctrine:migrations:migrate --env=test prepare it. Every test is rolled back.
 */
uses(KernelTestCase::class);

beforeEach(function () {
    static::bootKernel();
    $container = static::getContainer();

    $this->entityManager = $container->get(EntityManagerInterface::class);
    $this->entityManager->getConnection()->beginTransaction();

    $this->users = new DoctrineUserRepository($this->entityManager);
    $this->transaction = new DoctrineTransaction($this->entityManager);
    $this->dispatcher = $container->get(DomainEventDispatcher::class);

    // The events promote and demote record reach the listeners of the application.
    $this->heard = [];
    $container->get(EventDispatcherInterface::class)->addListener(
        UserPromoted::class,
        fn (UserPromoted $event) => $this->heard[] = $event,
    );
    $container->get(EventDispatcherInterface::class)->addListener(
        UserDemoted::class,
        fn (UserDemoted $event) => $this->heard[] = $event,
    );

    $user = User::register(
        'John Doe',
        Email::fromString('john.doe@example.com'),
        HashedPassword::fromHash('$2y$04$hash'),
    );
    $this->userId = $user->userId();
    $this->users->add($user);
    $this->entityManager->flush();
    // Forget the instance, so what the tests read comes from the database.
    $this->entityManager->clear();

    $this->promote = new PromoteUserHandler($this->users, $this->transaction, $this->dispatcher);
    $this->demote = new DemoteUserHandler($this->users, $this->transaction, $this->dispatcher);
});

afterEach(function () {
    $connection = $this->entityManager->getConnection();
    if ($connection->isTransactionActive()) {
        $connection->rollBack();
    }
});

it('registers a user that is not an admin', function () {
    expect($this->users->withUserId($this->userId)->isAdmin())->toBeFalse();
});

it('keeps the promotion of a user in the database', function () {
    ($this->promote)(new PromoteUserCommand($this->userId));
    $this->entityManager->clear();

    expect($this->users->withUserId($this->userId)->isAdmin())->toBeTrue();
});

it('tells the application that a user was promoted', function () {
    ($this->promote)(new PromoteUserCommand($this->userId));

    expect($this->heard)->toHaveCount(1)
        ->and($this->heard[0])->toBeInstanceOf(UserPromoted::class)
        ->and($this->heard[0]->userId->equalsTo($this->userId))->toBeTrue();
});

it('keeps the demotion of an admin in the database', function () {
    ($this->promote)(new PromoteUserCommand($this->userId));
    $this->entityManager->clear();

    ($this->demote)(new DemoteUserCommand($this->userId));
    $this->entityManager->clear();

    expect($this->users->withUserId($this->userId)->isAdmin())->toBeFalse();
});

it('tells the application that an admin was demoted', function () {
    ($this->promote)(new PromoteUserCommand($this->userId));
    $this->entityManager->clear();
    $this->heard = [];

    ($this->demote)(new DemoteUserCommand($this->userId));

    expect($this->heard)->toHaveCount(1)
        ->and($this->heard[0])->toBeInstanceOf(UserDemoted::class);
});

it('says nothing when the user already is an admin', function () {
    ($this->promote)(new PromoteUserCommand($this->userId));
    $this->entityManager->clear();
    $this->heard = [];

    ($this->promote)(new PromoteUserCommand($this->userId));

    expect($this->heard)->toBe([]);
});

it('does not promote a user that is not registered', function () {
    $unknown = UserId::generate();

    expect(fn () => ($this->promote)(new PromoteUserCommand($unknown)))
        ->toThrow(EntityNotFound::class)
        ->and($this->heard)->toBe([]);
});

it('does not demote a user that is not registered', function () {
    expect(fn () => ($this->demote)(new DemoteUserCommand(UserId::generate())))
        ->toThrow(EntityNotFound::class);
});
