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
use App\Application\Identity\ListUsers\UserSortField;
use App\Application\Identity\UserReader;
use App\Application\Identity\UserTotals;
use App\Application\Identity\UserView;
use App\Application\Shared\Page;
use App\Application\Shared\Pagination;
use App\Application\Shared\SortDirection;
use App\Domain\Identity\User;
use BackedEnum;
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

        $builder = $this->matching($query)
            ->select('u.userId AS userId', 'u.name AS name', 'u.email AS email', 'u.admin AS admin')
            ->setFirstResult($request->offset())
            ->setMaxResults($request->size);
        // The directions Doctrine takes are its own SortDirection, the global enum of PHP 8.6
        // that symfony/polyfill-php86 (which doctrine/orm requires) provides before it.
        foreach ($query->sort as $key) {
            $builder->addOrderBy(
                self::column($key->field),
                $key->direction === SortDirection::Descending ? \SortDirection::Descending : \SortDirection::Ascending,
            );
        }
        // Users the sort cannot tell apart keep the same order, so a user is never on two pages.
        $builder->addOrderBy('u.userId', \SortDirection::Ascending);

        /** @var list<array{userId: User\UserId, name: string, email: User\Email, admin: bool}> $rows */
        $rows = $builder->getQuery()->getArrayResult();

        return new Page(
            array_map(
                static fn (array $row): UserView => new UserView($row['userId'], $row['name'], $row['email'], $row['admin']),
                $rows,
            ),
            $pagination,
        );
    }

    /**
     * @inheritDoc
     */
    public function totals(): UserTotals
    {
        // One pass over the users. SUM is null when there are none, hence the COALESCE.
        /** @var array{total: int|string, admins: int|string} $row */
        $row = $this->entityManager->createQueryBuilder()
            ->from(User::class, 'u')
            ->select(
                'COUNT(u.userId) AS total',
                'COALESCE(SUM(CASE WHEN u.admin = true THEN 1 ELSE 0 END), 0) AS admins',
            )
            ->getQuery()
            ->getSingleResult();

        // Nobody can be banned until banning exists.
        // TODO: count the banned with a SUM(CASE ...) like the admins when the ban is implemented.
        return new UserTotals((int) $row['total'], (int) $row['admins'], 0);
    }

    /**
     * What the users are ordered by to sort them by a field: names and email addresses without
     * telling their case apart.
     */
    private static function column(BackedEnum $field): string
    {
        return match ($field) {
            UserSortField::Name => 'LOWER(u.name)',
            UserSortField::Email => 'LOWER(u.email)',
        };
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
