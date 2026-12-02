<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Thread;

use App\Domain\Forum\Thread;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * ThreadFormData
 *
 * What the new thread form collects. The constraints only give quick feedback on the
 * form; the domain remains the source of truth for what is valid.
 *
 * @package App\Infrastructure\Http\Thread
 */
final class ThreadFormData
{
    #[Assert\NotBlank(message: 'Please enter a title.')]
    #[Assert\Length(max: Thread::TITLE_MAX_LENGTH, maxMessage: 'The title cannot be longer than {{ limit }} characters.')]
    public ?string $title = null;

    #[Assert\NotBlank(message: 'Please describe your question.')]
    public ?string $content = null;
}
