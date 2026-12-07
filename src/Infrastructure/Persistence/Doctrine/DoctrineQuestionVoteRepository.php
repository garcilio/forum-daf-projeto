<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine;

use App\Domain\Forum\Question;
use App\Domain\Forum\QuestionVote;
use App\Domain\Forum\QuestionVoteRepository;
use App\Domain\Identity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(QuestionVoteRepository::class)]
final readonly class DoctrineQuestionVoteRepository implements QuestionVoteRepository
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function add(QuestionVote $vote): QuestionVote
    {
        $this->entityManager->persist($vote);

        return $vote;
    }

    public function hasVote(Question $question, User $voter): bool
    {
        return $this->entityManager->getRepository(QuestionVote::class)->count([
            'question' => $question,
            'voter' => $voter,
        ]) > 0;
    }
}