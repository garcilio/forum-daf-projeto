<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Domain\Identity\User;

use App\Domain\Identity\Exception\InvalidBanReason;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use JsonSerializable;

/**
 * Banishment
 *
 * @package App\Domain\Identity\User
 */
#[ORM\Embeddable]
final readonly class Banishment implements JsonSerializable
{
    /** The fewest characters a reason has, not counting the white space around it. */
    public const int REASON_MIN_LENGTH = 10;

    /** The most characters a reason has: what its column holds. */
    public const int REASON_MAX_LENGTH = 255;

    private function __construct(
        // The columns are nullable because the user, not the embeddable, is the one that may have no banishment:
        // a Banishment never holds a null, but the columns are all NULL when the user is not banned.
        #[ORM\Column(type: 'string', nullable: true)]
        private string $reason,
        #[ORM\Column(name: 'occurred_on', type: 'datetime_immutable', nullable: true)]
        private DateTimeImmutable $occurredOn,
    ) {
    }

    /**
     * Creates an instance with the provided reason and occurrence date.
     *
     * When no occurrence date is provided, the current date and time are used. The reason is kept
     * as it was written, but it is the text without the white space around it that has to be
     * long enough.
     *
     * @param string $reason The reason associated with the instance.
     * @param DateTimeImmutable|null $occurredOn The date and time when the event occurred.
     *
     * @return self
     * @throws InvalidBanReason If the reason is blank, shorter than {@see REASON_MIN_LENGTH} or longer
     *                          than {@see REASON_MAX_LENGTH} characters.
     */
    public static function withReason(string $reason, ?DateTimeImmutable $occurredOn = null): self
    {
        self::assertValidReason($reason);

        return new self($reason, $occurredOn ?? new DateTimeImmutable());
    }

    /**
     * Makes sure the given reason can be the reason of a banishment.
     *
     * @param string $reason The reason to check.
     *
     * @throws InvalidBanReason If the reason is blank, too short or too long.
     */
    private static function assertValidReason(string $reason): void
    {
        $length = mb_strlen(trim($reason));

        if ($length === 0) {
            throw InvalidBanReason::blank();
        }

        if ($length < self::REASON_MIN_LENGTH) {
            throw InvalidBanReason::tooShort();
        }

        if (mb_strlen($reason) > self::REASON_MAX_LENGTH) {
            throw InvalidBanReason::tooLong();
        }
    }

    /**
     * Banishment reason
     *
     * @return string
     */
    public function reason(): string
    {
        return $this->reason;
    }

    /**
     * Banishment occurredOn
     *
     * @return DateTimeImmutable
     */
    public function occurredOn(): DateTimeImmutable
    {
        return $this->occurredOn;
    }

    /**
     * @inheritDoc
     * @return array<string, string|DateTimeImmutable>
     */
    public function jsonSerialize(): array
    {
        return [
            'reason' => $this->reason,
            'occurredOn' => $this->occurredOn->format(DATE_W3C),
        ];
    }
}
