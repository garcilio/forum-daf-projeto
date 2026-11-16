<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Identity\UpdateUserDetails;

use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\UserId;

/**
 * UpdateUserDetailsCommand
 *
 * @package App\Application\Identity\UpdateUserDetails
 */
final readonly class UpdateUserDetailsCommand
{
    public function __construct(
        public UserId $userId,
        public Email $email,
        public string $name,
    ) {
    }
}
