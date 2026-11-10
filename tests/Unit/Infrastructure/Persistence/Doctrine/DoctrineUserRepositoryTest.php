<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Persistence\Doctrine;

use App\Domain\Identity\User;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\UserId;
use App\Domain\Identity\UserRepository;
use App\Domain\Shared\Exception\EntityNotFound;
use App\Infrastructure\Persistence\Doctrine\DoctrineUserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Exception\ORMException;
use Mockery;

arch('it is immutable')
    ->expect(DoctrineUserRepository::class)
    ->toBeFinal()
    ->toBeReadonly();

beforeEach(function () {
    $this->entityManager = Mockery::mock(EntityManagerInterface::class);
    $this->user = Mockery::mock(User::class);

    $this->repository = new DoctrineUserRepository($this->entityManager);
});

afterEach(fn () => Mockery::close());

it('implements the UserRepository port', function () {
    expect($this->repository)->toBeInstanceOf(UserRepository::class);
});

it('persists the added user and returns it', function () {
    $this->entityManager->shouldReceive('persist')->once()->with($this->user);

    expect($this->repository->add($this->user))->toBe($this->user);
});

it('leaves the flush to the caller', function () {
    $this->entityManager->shouldReceive('persist')->once()->with($this->user);
    $this->entityManager->shouldNotReceive('flush');

    $this->repository->add($this->user);
});

it('does not hide persistence failures', function () {
    $failure = new class ('cannot persist') extends \RuntimeException implements ORMException {
    };
    $this->entityManager->shouldReceive('persist')->once()->with($this->user)->andThrow($failure);

    expect(fn () => $this->repository->add($this->user))->toThrow($failure);
});

it('finds a user by email address', function () {
    $email = Email::fromString('john.doe@example.com');
    $ormRepository = Mockery::mock(EntityRepository::class);
    $this->entityManager->shouldReceive('getRepository')->once()->with(User::class)->andReturn($ormRepository);
    $ormRepository->shouldReceive('findOneBy')->once()->with(['email' => $email])->andReturn($this->user);

    expect($this->repository->findByEmail($email))->toBe($this->user);
});

it('returns null when no user has the email address', function () {
    $email = Email::fromString('nobody@example.com');
    $ormRepository = Mockery::mock(EntityRepository::class);
    $this->entityManager->shouldReceive('getRepository')->once()->with(User::class)->andReturn($ormRepository);
    $ormRepository->shouldReceive('findOneBy')->once()->with(['email' => $email])->andReturn(null);

    expect($this->repository->findByEmail($email))->toBeNull();
});

it('finds a user by identifier', function () {
    $userId = UserId::generate();
    $ormRepository = Mockery::mock(EntityRepository::class);
    $this->entityManager->shouldReceive('getRepository')->once()->with(User::class)->andReturn($ormRepository);
    $ormRepository->shouldReceive('findOneBy')->once()->with(['userId' => $userId])->andReturn($this->user);

    expect($this->repository->findById($userId))->toBe($this->user);
});

it('returns null when no user has the identifier', function () {
    $userId = UserId::generate();
    $ormRepository = Mockery::mock(EntityRepository::class);
    $this->entityManager->shouldReceive('getRepository')->once()->with(User::class)->andReturn($ormRepository);
    $ormRepository->shouldReceive('findOneBy')->once()->with(['userId' => $userId])->andReturn(null);

    expect($this->repository->findById($userId))->toBeNull();
});

it('returns the user stored under the identifier', function () {
    $userId = UserId::generate();
    $ormRepository = Mockery::mock(EntityRepository::class);
    $this->entityManager->shouldReceive('getRepository')->once()->with(User::class)->andReturn($ormRepository);
    $ormRepository->shouldReceive('findOneBy')->once()->with(['userId' => $userId])->andReturn($this->user);

    expect($this->repository->withUserId($userId))->toBe($this->user);
});

it('does not return a user that is not stored under the identifier', function () {
    $userId = UserId::generate();
    $ormRepository = Mockery::mock(EntityRepository::class);
    $this->entityManager->shouldReceive('getRepository')->once()->with(User::class)->andReturn($ormRepository);
    $ormRepository->shouldReceive('findOneBy')->once()->with(['userId' => $userId])->andReturn(null);

    expect(fn () => $this->repository->withUserId($userId))->toThrow(EntityNotFound::class);
});

it('says which user was not found', function () {
    $userId = UserId::generate();
    $ormRepository = Mockery::mock(EntityRepository::class);
    $this->entityManager->shouldReceive('getRepository')->once()->andReturn($ormRepository);
    $ormRepository->shouldReceive('findOneBy')->once()->andReturnNull();

    try {
        $this->repository->withUserId($userId);
    } catch (EntityNotFound $notFound) {
        expect($notFound->meta())->toBe(['aggregate' => 'user', 'identifier' => $userId->value()])
            ->and($notFound->details())->toContain($userId->value());
    }
});
