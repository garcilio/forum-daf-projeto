<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Forum\ListQuestions;

use App\Domain\Identity\User\UserId;

/**
 * QuestionFilter
 *
 * What narrows down the list of questions. A criterion that is null does not narrow anything.
 *
 * @package App\Application\Forum\ListQuestions
 */
final readonly class QuestionFilter
{
    /** @var string|null The text the questions must contain, or null. Never blank. */
    public ?string $text;

    /**
     * @param string|null $text Text a question's title or body must contain, whatever its case.
     *                          Blank text is no criterion.
     * @param UserId|null $owner Only the questions posted by this user.
     */
    public function __construct(
        ?string $text = null,
        public ?UserId $owner = null,
    ) {
        $text = $text === null ? null : trim($text);
        $this->text = $text === '' ? null : $text;
    }
}
