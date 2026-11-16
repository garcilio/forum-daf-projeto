<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Identity\ChangePassword;

use App\Domain\Identity\User\PlainPassword;
use App\Domain\Identity\User\UserId;
use SensitiveParameter;

/**
 * ChangePasswordCommand
 *
 * @package App\Application\Identity\ChangePassword
 */
final readonly class ChangePasswordCommand
{
    public function __construct(
        public UserId $userId,
        #[SensitiveParameter]
        public PlainPassword $currentPassword,
        #[SensitiveParameter]
        public PlainPassword $newPassword,
    ) {
    }
}
