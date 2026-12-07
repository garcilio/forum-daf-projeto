<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Forum\ListQuestions;

use App\Application\Forum\QuestionReader;
use App\Application\Shared\Page;

/**
 * QuestionList
 *
 * @package App\Application\Forum\ListQuestions
 */
final readonly class QuestionList
{

    public function __construct(private QuestionReader $reader)
    {
    }

    public function __invoke(QuestionListQuery $query): Page
    {
        return $this->reader->search($query);
    }
}
