<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Forum;

use App\Application\Identity\UserView;
use App\Domain\Forum\Question;
use App\Domain\Forum\Question\QuestionId;
use JsonSerializable;
use Slick\JSONAPI\Object\SchemaDiscover\Attributes\AsResourceObject;
use Slick\JSONAPI\Object\SchemaDiscover\Attributes\ResourceAttribute;
use Slick\JSONAPI\Object\SchemaDiscover\Attributes\ResourceIdentifier;

/**
 * QuestionView
 *
 * @package App\Application\Forum
 */
#[AsResourceObject(type: 'questions')]
final readonly class QuestionView implements JsonSerializable
{
    public function __construct(
        #[ResourceIdentifier]
        public QuestionId $questionId,
        #[ResourceAttribute]
        public string     $title,
        #[ResourceAttribute]
        public string     $body,
        #[ResourceAttribute]
        public UserView   $user,
        #[ResourceAttribute]
        public ?string    $createdAt,
        #[ResourceAttribute]
        public int       $voteCount = 0,
    ) {
    }

    public static function fromQuestion(Question $question): self
    {
        return new self(
            questionId: $question->questionId(),
            title: $question->title(),
            body: $question->body(),
            user: UserView::fromUser($question->user()),
            createdAt: $question->createdAt()->format(DATE_W3C),
            voteCount: $question->voteCount(),
        );
    }

    /**
     * @param array{questionid: string, title: string, body: string, createdat: string,
     *     name: string, email: string, userid: string} $row
     * @return self
     */
    public static function fromRow(array $row): self
    {
        return new self(
            questionId: QuestionId::fromString($row['questionid']),
            title: $row['title'],
            body: $row['body'],
            user: UserView::fromRow($row),
            createdAt: new \DateTimeImmutable($row['createdat'])->format(DATE_W3C),
        );
    }

    /**
     * @inheritDoc
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'questionId' => $this->questionId,
            'title' => $this->title,
            'body' => $this->body,
            'user' => $this->user,
            'createdAt' => $this->createdAt,
            'voteCount' => $this->voteCount,
        ];
    }
}
