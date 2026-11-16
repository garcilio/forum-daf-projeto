<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine;

use App\Domain\Identity\User;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\UserId;
use App\Domain\Identity\UserRepository;
use App\Domain\Shared\Exception\EntityNotFound;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/**
 * DoctrineUserRepository
 *
 * @package App\Infrastructure\Persistence\Doctrine
 */
#[AsAlias(UserRepository::class)]
final readonly class DoctrineUserRepository implements UserRepository
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    /**
     * @inheritDoc
     */
    public function add(User $user): User
    {
        $this->entityManager->persist($user);
        return $user;
    }

    /**
     * @inheritDoc
     */
    public function findByEmail(Email $email): ?User
    {
        return $this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]);
    }

    /**
     * @inheritDoc
     */
    public function findById(UserId $userId): ?User
    {
        return $this->entityManager->getRepository(User::class)->findOneBy(['userId' => $userId]);
    }

    /**
     * @inheritDoc
     */
    public function withUserId(UserId $userId): User
    {
        $user = $this->entityManager->getRepository(User::class)->findOneBy(['userId' => $userId]);
        if ($user instanceof User) {
            return $user;
        }
        throw new EntityNotFound('user', (string) $userId);
    }
}
