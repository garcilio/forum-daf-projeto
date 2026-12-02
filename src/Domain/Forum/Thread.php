<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Domain\Forum;

use App\Domain\Forum\Event\ThreadCreated;
use App\Domain\Forum\Thread\ThreadId;
use App\Domain\Identity\User;
use App\Domain\Shared\Event\EventGenerator;
use App\Domain\Shared\Event\EventGeneratorMethods;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

/**
 * Thread
 *
 * @package App\Domain\Forum
 */
#[ORM\Entity]
#[ORM\Table(name: 'forum_threads')]
class Thread implements EventGenerator
{
    use EventGeneratorMethods;

    /** Matches the length of the "title" column. */
    public const int TITLE_MAX_LENGTH = 255;

    /**
     * Creates a thread instance.
     *
     * @param ThreadId $threadId The thread identifier.
     * @param string $title The thread title.
     * @param string $content The thread content.
     * @param User $author The user who created the thread.
     * @param DateTimeImmutable $createdAt The creation timestamp.
     */
    private function __construct(
        #[ORM\Id]
        #[ORM\GeneratedValue(strategy: 'NONE')]
        #[ORM\Column(name: 'id', type: 'thread_id')]
        private readonly ThreadId $threadId,

        #[ORM\Column(name: 'title', type: 'string')]
        private string $title,

        #[ORM\Column(name: 'content', type: 'text')]
        private string $content,

        #[ORM\ManyToOne(targetEntity: User::class, fetch: 'EAGER')]
        #[ORM\JoinColumn(name: 'author_id', referencedColumnName: 'id', nullable: false)]
        private User $author,

        #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
        private DateTimeImmutable $createdAt,
    ) {
    }

    /**
     * Creates a new thread authored by the given user.
     *
     * A new thread identifier is generated, the creation timestamp is set to
     * the current time, and a domain event is recorded.
     *
     * @param string $title The thread title.
     * @param string $content The thread content.
     * @param User $author The user creating the thread.
     *
     * @return Thread The newly created thread.
     */
    public static function create(string $title, string $content, User $author): Thread
    {
        $thread = new self(
            ThreadId::generate(),
            $title,
            $content,
            $author,
            new DateTimeImmutable(),
        );

        $thread->recordThat(new ThreadCreated($thread->threadId, $author->userId(), $title));

        return $thread;
    }

    /**
     * Returns the thread's unique identifier.
     *
     * @return ThreadId The thread identifier.
     */
    public function threadId(): ThreadId
    {
        return $this->threadId;
    }

    /**
     * Returns the thread title.
     *
     * @return string The thread title.
     */
    public function title(): string
    {
        return $this->title;
    }

    /**
     * Returns the thread content.
     *
     * @return string The thread content.
     */
    public function content(): string
    {
        return $this->content;
    }

    /**
     * Returns the thread's author.
     *
     * @return User The user who created the thread.
     */
    public function author(): User
    {
        return $this->author;
    }

    /**
     * Returns the thread's creation timestamp.
     *
     * @return DateTimeImmutable The creation timestamp.
     */
    public function createdAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }
}
