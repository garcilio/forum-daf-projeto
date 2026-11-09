<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Console\OAuth;

use League\Bundle\OAuth2ServerBundle\Manager\ClientManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * DeleteClientCommand
 *
 * Removes an OAuth application, and with it the codes and tokens it was given. It does what
 * the bundle's league:oauth2-server:delete-client does, after asking for confirmation.
 *
 * @package App\Infrastructure\Console\OAuth
 */
#[AsCommand(name: 'app:oauth:client:delete', description: 'Removes an OAuth application and its tokens')]
final readonly class DeleteClientCommand
{
    /**
     * @param ClientManagerInterface $clients Stores the applications.
     */
    public function __construct(private ClientManagerInterface $clients)
    {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument('The client identifier')]
        string $identifier,
        #[Option('Do not ask for confirmation')]
        bool $force = false,
    ): int {
        $client = $this->clients->find($identifier);
        if ($client === null) {
            $io->error(sprintf('The OAuth application "%s" does not exist.', $identifier));

            return Command::FAILURE;
        }

        if (!$force && !$io->confirm(sprintf('Remove "%s" and revoke everything it was given?', $client->getName()), false)) {
            $io->warning('Nothing was removed. Use --force to remove it without being asked.');

            return Command::FAILURE;
        }

        $this->clients->remove($client);

        $io->success('OAuth application removed.');

        return Command::SUCCESS;
    }
}
