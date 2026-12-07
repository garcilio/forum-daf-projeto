<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Forum\VoteQuestion;

use App\Domain\Forum\Question\QuestionId;
use App\Domain\Forum\Question\VoteIntention;
use App\Domain\Identity\User\UserId;

final readonly class VoteQuestionCommand
{
    public function __construct(
        public QuestionId $questionId,
        public UserId $voterId,
        public VoteIntention $intention,
    ) {
    }
}