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
use App\Domain\Forum\Question\QuestionId;
use App\Domain\Forum\QuestionRepository;
use App\Domain\Shared\Exception\EntityNotFound;
<<<<<<< HEAD
use Doctrine\ORM\EntityManager;
=======
>>>>>>> origin/main
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/**
 * DoctrineQuestionRepository
 *
 * @package App\Infrastructure\Persistence\Doctrine
 */
#[AsAlias(QuestionRepository::class)]
final readonly class DoctrineQuestionRepository implements QuestionRepository
{

    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    /**
     * @inheritDoc
     */
    public function add(Question $question): Question
    {
        $this->entityManager->persist($question);
        return $question;
    }

    public function withQuestionId(QuestionId $questionId): Question
    {
        $question = $this->entityManager->find(Question::class, $questionId);
<<<<<<< HEAD
        if ($question === null) {
            throw new EntityNotFound('Question', $questionId->value());
        }

        return $question;
=======
        if ($question instanceof Question) {
            return $question;
        }

        throw new EntityNotFound('question', $questionId->value());
>>>>>>> origin/main
    }

    public function remove(Question $question): void
    {
        $this->entityManager->remove($question);
    }
}
