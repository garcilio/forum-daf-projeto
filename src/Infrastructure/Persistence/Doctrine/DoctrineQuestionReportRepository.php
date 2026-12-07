<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine;

use App\Domain\Forum\QuestionReport;
use App\Domain\Forum\QuestionReportRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(QuestionReportRepository::class)]
final readonly class DoctrineQuestionReportRepository implements QuestionReportRepository
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function add(QuestionReport $report): QuestionReport
    {
        $this->entityManager->persist($report);

        return $report;
    }
}