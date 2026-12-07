<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Domain\Forum;

use App\Domain\Forum\Question\VoteIntention;
use App\Domain\Identity\User;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'question_votes')]
#[ORM\UniqueConstraint(name: 'uniq_question_vote_user', columns: ['question_id', 'voter_id'])]
class QuestionVote
{
    private function __construct(
        #[ORM\Id]
        #[ORM\GeneratedValue]
        #[ORM\Column(type: 'integer')]
        private ?int $id,

        #[ORM\ManyToOne(targetEntity: Question::class)]
        #[ORM\JoinColumn(name: 'question_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
        private readonly Question $question,

        #[ORM\ManyToOne(targetEntity: User::class)]
        #[ORM\JoinColumn(name: 'voter_id', referencedColumnName: 'id', nullable: false)]
        private readonly User $voter,

        #[ORM\Column(type: 'string', enumType: VoteIntention::class, length: 4)]
        private readonly VoteIntention $intention,

        #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
        private readonly DateTimeImmutable $createdAt,
    ) {
    }

    public static function create(Question $question, User $voter, VoteIntention $intention): self
    {
        return new self(null, $question, $voter, $intention, new DateTimeImmutable());
    }

    public function question(): Question
    {
        return $this->question;
    }

    public function voter(): User
    {
        return $this->voter;
    }

    public function intention(): VoteIntention
    {
        return $this->intention;
    }

    public function createdAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }
}