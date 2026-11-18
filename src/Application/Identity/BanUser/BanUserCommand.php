<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Identity\BanUser;

use App\Domain\Identity\User\UserId;
use Slick\JSONAPI\Object\SchemaDiscover\Attributes\AsResourceObject;

/**
 * BanUserCommand
 *
 * @package App\Application\Identity\BanUser
 */
#[AsResourceObject(type: 'banishment')]
final readonly class BanUserCommand
{
    public function __construct(
        public UserId $userId,
        public string $reason
    ) {
    }
}
