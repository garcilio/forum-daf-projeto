<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Domain\Forum;

use App\Domain\Identity\User;

interface QuestionVoteRepository
{
    public function add(QuestionVote $vote): QuestionVote;

    public function hasVote(Question $question, User $voter): bool;
}