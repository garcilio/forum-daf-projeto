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
     */
    public function __construct(
        public string $userId,
    ) {
    }
}
