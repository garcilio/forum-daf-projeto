<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Account;

use App\Domain\Identity\User\PlainPassword;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * ChangePasswordData
 *
 * What the form that changes the password collects. The constraints only give quick feedback
 * on the form; the domain value objects remain the source of truth for what is valid.
 *
 * @package App\Infrastructure\Http\Account
 */
final class ChangePasswordData
{
    #[Assert\NotBlank(message: 'Please enter your current password.')]
    public ?string $currentPassword = null;

    #[Assert\NotBlank(message: 'Please choose a new password.')]
    #[Assert\Length(
        min: PlainPassword::MIN,
        max: PlainPassword::MAX,
        minMessage: 'Your password must be at least {{ limit }} characters.',
        maxMessage: 'Your password is too long.',
    )]
    public ?string $newPassword = null;
}
