<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine;

use App\Domain\Forum\Tag;
use App\Domain\Forum\TagRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityNotFoundException;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(TagRepository::class)]
final readonly class DoctrineTagRepository implements TagRepository
{
    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
    }

    public function add(Tag $tag): Tag
    {
        $this->entityManager->persist($tag);

        return $tag;
    }

    public function withId(int $id): Tag
    {
        $tag = $this->entityManager->find(Tag::class, $id);

        if (!$tag instanceof Tag) {
            throw new EntityNotFoundException('Tag not found.');
        }

        return $tag;
    }
}
