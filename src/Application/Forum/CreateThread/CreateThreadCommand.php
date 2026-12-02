<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Forum\CreateThread;

use App\Domain\Identity\User\UserId;

/**
 * CreateThreadCommand
 *
 * @package App\Application\Forum\CreateThread
 */
final readonly class CreateThreadCommand
{
    /**
     * @param string $title The thread title.
     * @param string $content The thread content.
     * @param UserId $authorId The identifier of the user creating the thread.
     */
    public function __construct(
        public string $title,
        public string $content,
        public UserId $authorId,
    ) {
    }
}
