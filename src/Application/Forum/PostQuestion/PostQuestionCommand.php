<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Forum\PostQuestion;

use App\Domain\Identity\User\UserId;
use Slick\JSONAPI\Object\SchemaDiscover\Attributes\AsResourceObject;
use Slick\JSONAPI\Object\SchemaDiscover\Attributes\RelationshipIdentifier;
use Slick\JSONAPI\Object\SchemaDiscover\Attributes\ResourceAttribute;

/**
 * PostQuestionCommand
 *
 * @package App\Application\Forum\PostQuestion
 */
#[AsResourceObject]
final readonly class PostQuestionCommand
{
    public function __construct(
        #[ResourceAttribute]
        public string $title,
        #[ResourceAttribute]
        public string $body,
        #[RelationshipIdentifier(name: "owner", className: UserId::class)]
        public UserId $userId,
    ) {
    }
}
