<?php

declare(strict_types=1);

namespace App\Application\Forum\ChangeQuestion;

use App\Domain\Forum\Question\QuestionId;
use Slick\JSONAPI\Object\SchemaDiscover\Attributes\AsResourceObject;
use Slick\JSONAPI\Object\SchemaDiscover\Attributes\RelationshipIdentifier;
use Slick\JSONAPI\Object\SchemaDiscover\Attributes\ResourceAttribute;
use App\Domain\Identity\User\UserId;

#[AsResourceObject]
final readonly class ChangeQuestionCommand
{
    public function __construct(
        #[ResourceAttribute]
        public string $title,

        #[ResourceAttribute]
        public string $body,

        #[RelationshipIdentifier(name: 'question', className: QuestionId::class)]
        public QuestionId $questionId,

        #[RelationshipIdentifier(name: 'owner', className: UserId::class)]
        public UserId $userId,
    ) {}
}
