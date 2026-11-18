<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\Persistence\Doctrine;

use App\Domain\Identity\User;
use App\Domain\Identity\User\Banishment;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\HashedPassword;
use App\Infrastructure\Persistence\Doctrine\DoctrineUserRepository;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Runs against the real "app_test" database: bin/console doctrine:database:create --env=test
 * and doctrine:migrations:migrate --env=test prepare it. Every test is rolled back.
 */
uses(KernelTestCase::class);

beforeEach(function () {
    static::bootKernel();

    $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);
    $this->entityManager->getConnection()->beginTransaction();

    $this->users = new DoctrineUserRepository($this->entityManager);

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
});

afterEach(function () {
    $connection = $this->entityManager->getConnection();
    if ($connection->isTransactionActive()) {
        $connection->rollBack();
    }
});

it('reads a user that was never banned with no banishment', function () {
    $user = $this->users->withUserId($this->userId);

    expect($user->isBanned())->toBeFalse()
        ->and($user->banishment())->toBeNull();
});

it('keeps a user without banishment in the database with all its columns null', function () {
    $columns = $this->entityManager->getConnection()->fetchAssociative(
        'SELECT banned, reason, occurred_on FROM users WHERE email = ?',
        ['john.doe@example.com'],
    );

    expect($columns)->toBe(['banned' => false, 'reason' => null, 'occurred_on' => null]);
});

it('still reads no banishment after the user is changed and saved', function () {
    $this->users->withUserId($this->userId)->promote();
    $this->entityManager->flush();
    $this->entityManager->clear();

    $user = $this->users->withUserId($this->userId);

    expect($user->isAdmin())->toBeTrue()
        ->and($user->banishment())->toBeNull();
});

it('keeps the banishment of a banned user in the database', function () {
    $this->users->withUserId($this->userId)->ban('Spamming the forum');
    $this->entityManager->flush();
    $this->entityManager->clear();

    $user = $this->users->withUserId($this->userId);

    expect($user->isBanned())->toBeTrue()
        ->and($user->banishment())->toBeInstanceOf(Banishment::class)
        ->and($user->banishment()?->reason())->toBe('Spamming the forum')
        ->and($user->banishment()?->occurredOn())->toBeInstanceOf(DateTimeImmutable::class);
});
