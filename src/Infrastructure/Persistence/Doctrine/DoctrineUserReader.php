<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine;

use App\Application\Identity\ListUsers\ListUsersQuery;
use App\Application\Identity\ListUsers\UserReader;
use App\Application\Identity\UserView;
use App\Application\Shared\Page;
use App\Application\Shared\Pagination;
use App\Domain\Identity\User;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/**
 * DoctrineUserReader
 *
 * Reads the pages of the users list with partial selects, so the User aggregate is never
 * built (and never tracked by the entity manager) just to show a list.
 *
 * @package App\Infrastructure\Persistence\Doctrine
 */
#[AsAlias(UserReader::class)]
final readonly class DoctrineUserReader implements UserReader
{
    /** The character that escapes `%` and `_` in the text a user is searched by. */
    private const string ESCAPE = '!';

    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    /**
     * @inheritDoc
     */
    public function search(ListUsersQuery $query): Page
    {
        $request = $query->page;

        // Nobody can be banned until banning exists, so there is nobody to find with
        // banned=true; banned=false is every user and narrows nothing down.
        // TODO: filter on the real thing when the ban is implemented (see the todo test).
        if ($query->filter->banned === true) {
            return new Page([], Pagination::of($request, 0));
        }

        $total = (int) $this->matching($query)
            ->select('COUNT(u.userId)')
            ->getQuery()
            ->getSingleScalarResult();
        $pagination = Pagination::of($request, $total);

        // Nothing to read past the end of the list.
        if ($request->offset() >= $total) {
            return new Page([], $pagination);
        }

        /** @var list<array{userId: User\UserId, name: string, email: User\Email}> $rows */
        $rows = $this->matching($query)
            ->select('u.userId AS userId', 'u.name AS name', 'u.email AS email')
            ->orderBy('LOWER(u.name)')
            ->addOrderBy('u.name')
            ->addOrderBy('u.userId')
            ->setFirstResult($request->offset())
            ->setMaxResults($request->size)
            ->getQuery()
            ->getArrayResult();

        return new Page(
            array_map(
                static fn (array $row): UserView => new UserView($row['userId'], $row['name'], $row['email']),
                $rows,
            ),
            $pagination,
        );
    }

    /**
     * Starts a query with the users that match the filter of the given one.
     */
    private function matching(ListUsersQuery $query): QueryBuilder
    {
        $builder = $this->entityManager->createQueryBuilder()->from(User::class, 'u');
        $filter = $query->filter;

        if ($filter->text !== null) {
            // The text is data, not a pattern: `%` and `_` must not match anything else.
            $text = strtr(mb_strtolower($filter->text), [
                self::ESCAPE => self::ESCAPE . self::ESCAPE,
                '%' => self::ESCAPE . '%',
                '_' => self::ESCAPE . '_',
            ]);
            $matches = [sprintf("LOWER(u.name) LIKE :text ESCAPE '%s'", self::ESCAPE)];
            if ($query->withEmail) {
                // Searching by a field the caller cannot see would tell them what it holds.
                $matches[] = sprintf("LOWER(u.email) LIKE :text ESCAPE '%s'", self::ESCAPE);
            }

            $builder
                ->andWhere('(' . implode(' OR ', $matches) . ')')
                ->setParameter('text', '%' . $text . '%', Types::STRING);
        }

        if ($filter->admin !== null) {
            $builder->andWhere('u.admin = :admin')->setParameter('admin', $filter->admin, Types::BOOLEAN);
        }

        return $builder;
    }
}
