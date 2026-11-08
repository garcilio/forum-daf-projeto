<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Registration;

use App\Domain\Identity\User;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\PlainPassword;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * RegistrationData
 *
 * What the registration form collects. The constraints only give quick feedback on the
 * form; the domain value objects remain the source of truth for what is valid.
 *
 * @package App\Infrastructure\Http\Registration
 */
final class RegistrationData
{
    #[Assert\NotBlank(message: 'Please enter your name.')]
    #[Assert\Length(max: User::NAME_MAX_LENGTH, maxMessage: 'Your name cannot be longer than {{ limit }} characters.')]
    public ?string $name = null;

    #[Assert\NotBlank(message: 'Please enter your email.')]
    #[Assert\Length(max: Email::MAX_LENGTH, maxMessage: 'The email cannot be longer than {{ limit }} characters.')]
    #[Assert\Email(message: 'Please enter a valid email address.')]
    public ?string $email = null;

    #[Assert\NotBlank(message: 'Please choose a password.')]
    #[Assert\Length(
        min: PlainPassword::MIN,
        max: PlainPassword::MAX,
        minMessage: 'Your password must be at least {{ limit }} characters.',
        maxMessage: 'Your password is too long.',
    )]
    public ?string $plainPassword = null;

    #[Assert\IsTrue(message: 'You must agree to the terms of use.')]
    public bool $agreeTerms = false;
}
