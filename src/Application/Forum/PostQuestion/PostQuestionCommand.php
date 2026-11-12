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

/**
 * PostQuestionCommand
 *
 * @package App\Application\Forum\PostQuestion
 */
final readonly class PostQuestionCommand
{

    public function __construct(
        public string $title,
        public string $body,
        public UserId $userId,
    ) {
    }
}
