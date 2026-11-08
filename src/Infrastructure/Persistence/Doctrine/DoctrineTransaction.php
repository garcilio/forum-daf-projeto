<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine;

use App\Application\Exception\UniqueConstraintViolation;
use App\Application\Transaction;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;

/**
 * DoctrineTransaction
 *
 * Note that Doctrine closes the entity manager when a transaction fails, so after an
 * exception it must not be used again in the same process.
 *
 * @package App\Infrastructure\Persistence\Doctrine
 */
final readonly class DoctrineTransaction implements Transaction
{

    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    /**
     * @inheritDoc
     */
    public function run(callable $operation): mixed
    {
        try {
            return $this->entityManager->wrapInTransaction($operation);
        } catch (UniqueConstraintViolationException $violation) {
            throw new UniqueConstraintViolation($violation->getMessage(), 0, $violation);
        }
    }
}
