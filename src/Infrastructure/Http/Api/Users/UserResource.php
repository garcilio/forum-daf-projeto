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
 * UserResource
 *
 * A user as a JSON:API resource object, without the email address. It never carries
 * credentials.
 *
 * @package App\Infrastructure\Http\Api\Users
 */
#[AsResourceObject(type: 'users')]
final class UserResource
{
    /**
     * @param string $userId The user identifier, serialized as the resource `id`.
     * @param string $name The user's display name.
     */
    public function __construct(
        #[ResourceIdentifier]
        private readonly string $userId,
        #[ResourceAttribute]
        private readonly string $name,
    ) {
    }
}
