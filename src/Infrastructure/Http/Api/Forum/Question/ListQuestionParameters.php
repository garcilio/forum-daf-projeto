<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Api\Forum\Question;

use App\Infrastructure\Http\Api\PageParameters;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * ListQuestionParameters
 *
 * @package App\Infrastructure\Http\Api\Forum\Question
 */
final class ListQuestionParameters
{

    public function __construct(
        #[Assert\Valid]
        public PageParameters $page = new PageParameters()
    ) {
    }
}
