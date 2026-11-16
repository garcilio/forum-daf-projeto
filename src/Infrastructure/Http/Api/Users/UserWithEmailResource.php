<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Api\Users;

use Slick\JSONAPI\Object\SchemaDiscover\Attributes\AsResourceObject;
use Slick\JSONAPI\Object\SchemaDiscover\Attributes\ResourceAttribute;
use Slick\JSONAPI\Object\SchemaDiscover\Attributes\ResourceIdentifier;

/**
 * UserWithEmailResource
 *
 * The same `users` resource as UserResource plus the email address, for callers allowed to
 * see it. A separate class, so the member is absent (not null) for everyone else.
 *
 * @package App\Infrastructure\Http\Api\Users
 */
#[AsResourceObject(type: 'users')]
final class UserWithEmailResource
{
    /**
     * @param string $userId The user identifier, serialized as the resource `id`.
     * @param string $name The user's display name.
     * @param string $email The user's email address.
     */
    public function __construct(
        #[ResourceIdentifier]
        private readonly string $userId,
        #[ResourceAttribute]
        private readonly string $name,
        #[ResourceAttribute]
        private readonly string $email,
    ) {
    }
}
