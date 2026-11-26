<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine;

use App\Application\Forum\ListQuestions\QuestionListQuery;
use App\Application\Forum\QuestionReader;
use App\Application\Forum\QuestionView;
use App\Application\Shared\Page;
use App\Application\Shared\Pagination;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;

/**
 * DbalQuestionReader
 *
 * @package App\Infrastructure\Persistence\Doctrine
 */
final class DbalQuestionReader implements QuestionReader
{

    public function __construct(private Connection $connection)
    {
    }

    /**
     * @inheritDoc
     * @throws Exception
     */
    public function search(QuestionListQuery $query): Page
    {
        $pagination = $this->buildPagination($query);

        $dbalQuery = $this->connection->createQueryBuilder();
        $dbalQuery->select('q.id as questionId, q.title, q.body, q.created_at as createdAt,u.id as userId, u."name", u.email')
            ->from('questions', 'q')
            ->leftJoin('q', 'users', 'u', 'q.user_id = u.id')
            ->setMaxResults($pagination->size)
            ->setFirstResult($query->pageRequest->offset())
            ->addOrderBy('q.created_at', 'DESC');

        $rows = $dbalQuery->executeQuery()->fetchAllAssociative();

        $items = array_map(fn(array $row): QuestionView => QuestionView::fromRow($row), $rows);
        return new Page($items, $pagination);
    }

    /**
     * @throws Exception
     */
    private function buildPagination(QuestionListQuery $query): Pagination
    {
        $dbalQuery = $this->connection->createQueryBuilder();
        $dbalQuery->select('count(*) as total')
            ->from('questions', 'q');
        $total = $dbalQuery->executeQuery()->fetchFirstColumn();

        $pagination = new Pagination($query->pageRequest->number, $query->pageRequest->size, (int) $total[0]);
        return $pagination;
    }
}
