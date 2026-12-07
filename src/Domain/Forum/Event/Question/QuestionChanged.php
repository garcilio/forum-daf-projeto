<?php

declare (strict_types=1);

namespace App\Domain\Forum\Event\Question;

use App\Domain\Shared\Event\AbstractDomainEvent;
use App\Domain\Shared\Event\DomainEvent;
use App\Domain\Forum\Question\QuestionId;
use App\Domain\Identity\User\UserId;

final readonly class QuestionChanged extends AbstractDomainEvent implements DomainEvent
{
    public function __construct(public QuestionId $questionId, public UserId $userId, public string $title, public string $body)
    {
        parent::__construct();
    }

    public function jsonSerialize(): array
    {
        return [
            'questionId' => $this->questionId,
            'userId' => $this->userId,
            'title' => $this->title,
            'body' => $this->body
        ];
    }
}
