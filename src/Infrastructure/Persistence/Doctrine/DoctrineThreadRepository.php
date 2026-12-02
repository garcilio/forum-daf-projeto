<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine;

use App\Domain\Forum\Thread;
use App\Domain\Forum\Thread\ThreadId;
use App\Domain\Forum\ThreadRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/**
 * DoctrineThreadRepository
 *
 * @package App\Infrastructure\Persistence\Doctrine
 */
#[AsAlias(ThreadRepository::class)]
final readonly class DoctrineThreadRepository implements ThreadRepository
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    /**
     * @inheritDoc
     */
    public function add(Thread $thread): Thread
    {
        $this->entityManager->persist($thread);
        return $thread;
    }

    /**
     * @inheritDoc
     */
    public function findById(ThreadId $threadId): ?Thread
    {
        return $this->entityManager->getRepository(Thread::class)->findOneBy(['threadId' => $threadId]);
    }

    /**
     * @inheritDoc
     */
    public function findAll(): array
    {
        return $this->entityManager->getRepository(Thread::class)->findBy(
            [],
            ['createdAt' => 'DESC'],
        );
    }
}
