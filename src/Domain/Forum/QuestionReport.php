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
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'question_reports')]
class QuestionReport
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
        #[ORM\JoinColumn(name: 'reporter_id', referencedColumnName: 'id', nullable: false)]
        private readonly User $reporter,

        #[ORM\Column(type: 'text')]
        private readonly string $reason,

        #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
        private readonly DateTimeImmutable $createdAt,
    ) {
    }

    public static function create(Question $question, User $reporter, string $reason): self
    {
        return new self(null, $question, $reporter, $reason, new DateTimeImmutable());
    }

    public function question(): Question
    {
        return $this->question;
    }

    public function reporter(): User
    {
        return $this->reporter;
    }

    public function reason(): string
    {
        return $this->reason;
    }

    public function createdAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }
}