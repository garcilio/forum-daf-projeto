<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Api\Users;

use App\Application\Identity\UserView;
use App\Application\Shared\Page;
use IteratorAggregate;
use Slick\JSONAPI\Object\SchemaDiscover\Attributes\AsResourceCollection;
use Traversable;

/**
 * UsersCollection
 *
 * A page of users as a JSON:API resource collection. The `type` of a collection is fixed by
 * its attribute, so each type of resource has a wrapper of its own. The pagination `meta` and
 * `links` are not here: the encoder shares what a schema discovered from the first object it
 * saw, so what changes with every page is added to the document by PageEncoder.
 *
 * @implements IteratorAggregate<int, UserResource|UserWithEmailResource>
 *
 * @package App\Infrastructure\Http\Api\Users
 */
#[AsResourceCollection(type: 'users')]
final readonly class UsersCollection implements IteratorAggregate
{
    /**
     * @param Page<UserView> $page The page of users to show.
     * @param bool $withEmail Whether the caller may see the email addresses.
     */
    public function __construct(private Page $page, private bool $withEmail = false)
    {
    }

    /**
     * @inheritDoc
     *
     * @return Traversable<int, UserResource|UserWithEmailResource>
     */
    public function getIterator(): Traversable
    {
        return $this->page->map(
            fn (UserView $user): UserResource|UserWithEmailResource => UserResources::of($user, $this->withEmail),
        )->getIterator();
    }
}
