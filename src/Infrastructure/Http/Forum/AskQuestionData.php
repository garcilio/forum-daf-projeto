<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Forum;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * AskQuestionData
 *
 * What the "Ask a question" form holds.
 *
 * @package App\Infrastructure\Http\Forum
 */
final class AskQuestionData
{
    /** Matches the length of the "title" column. */
    public const int TITLE_MAX_LENGTH = 255;

    /** The design asks for a body of at least this many characters. */
    public const int BODY_MIN_LENGTH = 30;

    #[Assert\NotBlank(message: 'Please give your question a title.', normalizer: 'trim')]
    #[Assert\Length(max: self::TITLE_MAX_LENGTH, maxMessage: 'The title can have at most {{ limit }} characters.')]
    public ?string $title = null;

    #[Assert\NotBlank(message: 'Please describe your problem.', normalizer: 'trim')]
    #[Assert\Length(
        min: self::BODY_MIN_LENGTH,
        minMessage: 'Please describe your problem in at least {{ limit }} characters.',
        normalizer: 'trim',
    )]
    public ?string $body = null;
}
