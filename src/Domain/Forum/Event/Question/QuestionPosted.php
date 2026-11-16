<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Domain\Forum\Event\Question;

use App\Domain\Forum\Question\QuestionId;
use App\Domain\Identity\User\UserId;
use App\Domain\Shared\Event\AbstractDomainEvent;
use App\Domain\Shared\Event\DomainEvent;

/**
 * QuestionPosted
 *
 * @package App\Domain\Forum\Event\Question
 */
final readonly class QuestionPosted extends AbstractDomainEvent implements DomainEvent
{

    public function __construct(
        public QuestionId $questionId,
        public UserId $userId,
        public string $title,
        public string $body
    ) {
        parent::__construct();
    }

    /**
     * @inheritDoc
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'questionId' => $this->questionId,
            'userId' => $this->userId,
            'title' => $this->title,
            'body' => $this->body,
        ];
    }
}
