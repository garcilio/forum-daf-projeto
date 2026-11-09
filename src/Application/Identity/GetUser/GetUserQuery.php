<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Identity\GetUser;

/**
 * GetUserQuery
 *
 * @package App\Application\Identity\GetUser
 */
final readonly class GetUserQuery
{
    /**
     * @param string $userId The identifier of the user to show.
     * @param bool $withEmail Whether the caller may see the email address.
     */
    public function __construct(
        public string $userId,
        public bool $withEmail = false,
    ) {
    }
}
