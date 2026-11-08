<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Console;

use App\ApiAwareException;
use App\Application\Identity\RegisterUser\RegisterUserCommand;
use App\Application\Identity\RegisterUser\RegisterUserHandler;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\PlainPassword;
use SensitiveParameter;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Ask;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * CreateUserCommand
 *
 * Registers a user from the command line. When the password is not given as an argument it
 * is asked for with hidden input, which keeps it out of the shell history and the process list.
 *
 * @package App\Infrastructure\Console
 */
#[AsCommand(name: 'app:user:create', description: 'Registers a new user')]
final readonly class CreateUserCommand
{
    /**
     * @param RegisterUserHandler $registerUser The use case that registers the user.
     */
    public function __construct(private RegisterUserHandler $registerUser)
    {
    }

    /**
     * @param SymfonyStyle $io The input/output of the command.
     * @param string $name The user's display name.
     * @param string $email The user's email address.
     * @param string $password The user's plain password, asked for when missing.
     *
     * @return int The command status code.
     */
    public function __invoke(
        SymfonyStyle $io,
        #[Argument('The display name of the user')]
        string $name,
        #[Argument('The email address of the user')]
        string $email,
        #[Argument('The password of the user (asked for when omitted)')]
        #[Ask('Password', hidden: true)]
        #[SensitiveParameter]
        string $password,
    ): int {
        try {
            $user = ($this->registerUser)(new RegisterUserCommand(
                $name,
                Email::fromString($email),
                PlainPassword::fromString($password),
            ));
        } catch (ApiAwareException $error) {
            $io->error($error->details());

            return Command::FAILURE;
        }

        $io->success('User registered.');
        $io->definitionList(
            ['Id' => $user->id],
            ['Name' => $user->name],
            ['Email' => $user->email],
        );

        return Command::SUCCESS;
    }
}
