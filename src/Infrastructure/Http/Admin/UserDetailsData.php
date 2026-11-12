<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Admin;

use App\Domain\Identity\User;
use App\Domain\Identity\User\Email;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * UserDetailsData
 *
 * What the form that edits the details of a user collects. The constraints only give quick
 * feedback on the form; the domain value objects remain the source of truth for what is valid.
 *
 * @package App\Infrastructure\Http\Admin
 */
final class UserDetailsData
{
    public function __construct(
        #[Assert\NotBlank(message: 'Please enter the name.')]
        #[Assert\Length(max: User::NAME_MAX_LENGTH, maxMessage: 'The name cannot be longer than {{ limit }} characters.')]
        public ?string $name = null,

        #[Assert\NotBlank(message: 'Please enter the email.')]
        #[Assert\Length(max: Email::MAX_LENGTH, maxMessage: 'The email cannot be longer than {{ limit }} characters.')]
        #[Assert\Email(message: 'Please enter a valid email address.')]
        public ?string $email = null,
    ) {
    }
}
