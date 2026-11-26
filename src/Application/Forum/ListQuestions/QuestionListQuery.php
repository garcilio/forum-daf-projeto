<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Forum\ListQuestions;

use App\Application\Shared\PageRequest;

/**
 * QuestionListQuery
 *
 * @package App\Application\Forum\ListQuestions
 */
final readonly class QuestionListQuery
{
    public function __construct(
        public PageRequest $pageRequest
    ) {
    }
}
