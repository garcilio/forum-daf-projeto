<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Api\Forum\Question;

use App\Application\Forum\ListQuestions\QuestionFilter;
use App\Domain\Identity\User\UserId;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * QuestionFilterParameters
 *
 * The `filter[text]` and `filter[owner]` query parameters of the list of questions. The owner
 * is the identifier of the user that posted the questions.
 *
 * @package App\Infrastructure\Http\Api\Forum\Question
 */
final readonly class QuestionFilterParameters
{
    /** The longest text a list of questions is searched by. */
    public const int TEXT_MAX_LENGTH = 100;

    /**
     * @param string|null $text  Text a question's title or body must contain.
     * @param string|null $owner Identifier of the user that posted the questions. It comes in
     *                           as text from the query string, and is a UserId once validated.
     */
    public function __construct(
        #[Assert\Length(max: self::TEXT_MAX_LENGTH)]
        public ?string $text = null,
        #[Assert\Uuid]
        public ?string $owner = null,
    ) {
    }

    /**
     * Returns the filter the parameters ask for.
     *
     * @return QuestionFilter The filter.
     */
    public function toFilter(): QuestionFilter
    {
        $owner = $this->owner === null || trim($this->owner) === '' ? null : UserId::fromString($this->owner);

        return new QuestionFilter($this->text, $owner);
    }

    /**
     * Returns the `filter` query parameters that were asked for, to keep them in the links of
     * the other pages. A criterion that was not asked for is left out.
     *
     * @return array<string, string>
     */
    public function toQuery(): array
    {
        $filter = $this->toFilter();

        return array_filter([
            'text' => $filter->text,
            'owner' => $filter->owner?->value(),
        ], static fn (?string $value): bool => $value !== null);
    }
}
