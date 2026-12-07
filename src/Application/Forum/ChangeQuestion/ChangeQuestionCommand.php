<?php

declare(strict_types=1);

namespace App\Application\Forum\ChangeQuestion;

use App\Domain\Forum\Question\QuestionId;
use App\Domain\Identity\User\UserId;

final readonly class ChangeQuestionCommand
{
    public function __construct(
        public QuestionId $questionId,
        public UserId $actorId,
        public string $title,
        public string $body,
    ) {
    }
}
