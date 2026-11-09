<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Domain\Forum;

use App\Domain\Forum\Event\Question\QuestionPosted;
use App\Domain\Forum\Question\QuestionId;
use App\Domain\Identity\User;
use App\Domain\Shared\Event\EventGenerator;
use App\Domain\Shared\Event\EventGeneratorMethods;
use DateTimeImmutable;

/**
 * Question
 *
 * @package App\Domain\Forum
 */
class Question implements EventGenerator
{
    use EventGeneratorMethods;

    private function __construct(
        private readonly QuestionId $questionId,
        private readonly User $user,
        private string $title,
        private string $body,
        private readonly DateTimeImmutable $createdAt
    ) {
    }

    public static function createFromPost(User $user, string $title, string $body): Question
    {
        $questionId = QuestionId::generate();
        $event = new QuestionPosted($questionId, $user->userId(), $title, $body);

        $question = new self(
            $questionId,
            $user,
            $title,
            $body,
            $event->occurredOn()
        );

        $question->recordThat($event);

        return $question;
    }

    /**
     * Question questionId
     *
     * @return QuestionId
     */
    public function questionId(): QuestionId
    {
        return $this->questionId;
    }

    /**
     * Question user
     *
     * @return User
     */
    public function user(): User
    {
        return $this->user;
    }

    /**
     * Question title
     *
     * @return string
     */
    public function title(): string
    {
        return $this->title;
    }

    /**
     * Question body
     *
     * @return string
     */
    public function body(): string
    {
        return $this->body;
    }

    /**
     * Question createdAt
     *
     * @return DateTimeImmutable
     */
    public function createdAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

}
