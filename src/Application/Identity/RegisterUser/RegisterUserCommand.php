<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Identity\RegisterUser;

use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\PlainPassword;
use SensitiveParameter;

/**
 * RegisterUserCommand
 *
 * @package App\Application\Identity\RegisterUser
 */
final readonly class RegisterUserCommand
{
    /**
     * Initializes the object with the supplied identity and sensitive credentials.
     *
     * @param string $name User name
     * @param Email $email Email address
     * @param PlainPassword $password pretended password
     */
    public function __construct(
        public string                              $name,
        public Email                               $email,
        #[SensitiveParameter] public PlainPassword $password
    ) {
    }
}
