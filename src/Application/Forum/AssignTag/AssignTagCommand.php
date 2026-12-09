<?php

declare(strict_types=1);

namespace App\Application\Forum\AssignTag;

use App\Domain\Forum\Question\QuestionId;
use App\Domain\Identity\UserId;

final readonly class AssignTagCommand
{
    public function __construct(
        public QuestionId $questionId,
        public int $tagId,
        public UserId $actorId,
    ) {
    }
}
