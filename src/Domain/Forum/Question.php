<?php

declare(strict_types=1);

namespace App\Domain\Forum;

use App\Domain\Forum\Event\Question\QuestionChanged;
use App\Domain\Forum\Event\Question\QuestionPosted;
use App\Domain\Forum\Question\QuestionId;
use App\Domain\Forum\Question\VoteIntention;
use App\Domain\Identity\User;
use App\Domain\Shared\Event\EventGenerator;
use App\Domain\Shared\Event\EventGeneratorMethods;
use DateTimeImmutable;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'questions')]
class Question implements EventGenerator
{
    use EventGeneratorMethods;

    #[ORM\ManyToMany(targetEntity: Tag::class)]
    #[ORM\JoinTable(name: 'question_tags')]
    private Collection $tags;

    private function __construct(
        #[ORM\Id]
        #[ORM\GeneratedValue(strategy: 'NONE')]
        #[ORM\Column(name: 'id', type: 'question_id')]
        private readonly QuestionId $questionId,

        #[ORM\ManyToOne(targetEntity: User::class, fetch: 'EAGER')]
        #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id')]
        private readonly User $user,

        #[ORM\Column(type: 'string')]
        private string $title,

        #[ORM\Column(type: 'text')]
        private string $body,

        #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
        private readonly DateTimeImmutable $createdAt,

        #[ORM\Column(name: 'vote_count', type: 'integer', options: ['default' => 0])]
        private int $voteCount = 0,
    ) {
        $this->tags = new ArrayCollection();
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

    public function questionId(): QuestionId
    {
        return $this->questionId;
    }

    public function user(): User
    {
        return $this->user;
    }

    public function title(): string
    {
        return $this->title;
    }

    public function body(): string
    {
        return $this->body;
    }

    public function createdAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function voteCount(): int
    {
        return $this->voteCount;
    }

    public function addVote(VoteIntention $intention): void
    {
        $this->voteCount += $intention->change();
    }

    public function addTag(Tag $tag): void
    {
        if (!$this->tags->contains($tag)) {
            $this->tags->add($tag);
        }
    }

    public function change(string $title, string $body): void
    {
        $this->title = $title;
        $this->body = $body;

        $this->recordThat(new QuestionChanged(
            $this->questionId,
            $this->user->userId(),
            $title,
            $body
        ));
    }
}
