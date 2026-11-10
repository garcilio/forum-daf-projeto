<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Identity\UserPromotion;

use App\Domain\Identity\User\UserId;

/**
 * PromoteUserCommand
 *
 * @package App\Application\Identity\UserPromotion
 */
final readonly class PromoteUserCommand
{
    public function __construct(
        public UserId $userId,
    ) {
    }
}
