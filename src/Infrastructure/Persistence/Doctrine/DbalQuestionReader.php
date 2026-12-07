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
use Doctrine\DBAL\Query\QueryBuilder;
use Doctrine\DBAL\Types\Types;

/**
 * DbalQuestionReader
 *
 * @package App\Infrastructure\Persistence\Doctrine
 */
final class DbalQuestionReader implements QuestionReader
{

    /** Escapes the `%` and `_` of the searched text, which are data and not a pattern. */
    private const string ESCAPE = '!';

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

        $dbalQuery = $this->matching($query)
            ->select('q.id as questionId, q.title, q.body, q.created_at as createdAt,u.id as userId, u."name", u.email')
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
        $total = $this->matching($query)
            ->select('count(*) as total')
            ->executeQuery()
            ->fetchOne();

        return new Pagination($query->pageRequest->number, $query->pageRequest->size, (int) $total);
    }

    /**
     * Returns a query of the questions the filter of the list query lets through, with their
     * authors, but nothing selected yet: the count and the page share it.
     */
    private function matching(QuestionListQuery $query): QueryBuilder
    {
        $builder = $this->connection->createQueryBuilder()
            ->from('questions', 'q')
            ->leftJoin('q', 'users', 'u', 'q.user_id = u.id');
        $filter = $query->filter;

        if ($filter->text !== null) {
            $text = strtr(mb_strtolower($filter->text), [
                self::ESCAPE => self::ESCAPE . self::ESCAPE,
                '%' => self::ESCAPE . '%',
                '_' => self::ESCAPE . '_',
            ]);
            $builder
                ->andWhere(sprintf(
                    "(LOWER(q.title) LIKE :text ESCAPE '%1\$s' OR LOWER(q.body) LIKE :text ESCAPE '%1\$s')",
                    self::ESCAPE,
                ))
                ->setParameter('text', '%' . $text . '%', Types::STRING);
        }

        if ($filter->owner !== null) {
            $builder
                ->andWhere('q.user_id = :owner')
                ->setParameter('owner', $filter->owner->value(), Types::GUID);
        }

        return $builder;
    }
}
