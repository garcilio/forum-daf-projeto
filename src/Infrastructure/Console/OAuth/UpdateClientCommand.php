<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Console\OAuth;

use App\Infrastructure\Http\OAuth\Client\Client;
use App\Infrastructure\Http\OAuth\ClientRules;
use InvalidArgumentException;
use League\Bundle\OAuth2ServerBundle\Manager\ClientManagerInterface;
use League\Bundle\OAuth2ServerBundle\ValueObject\Grant;
use League\Bundle\OAuth2ServerBundle\ValueObject\RedirectUri;
use League\Bundle\OAuth2ServerBundle\ValueObject\Scope;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * UpdateClientCommand
 *
 * Changes an OAuth application. It does what the bundle's league:oauth2-server:update-client
 * does (add or remove redirect URIs, grant types and scopes, activate or deactivate), and
 * also changes the name, the logo and the web site.
 *
 * @package App\Infrastructure\Console\OAuth
 */
#[AsCommand(name: 'app:oauth:client:update', description: 'Updates an OAuth application')]
final readonly class UpdateClientCommand
{
    /**
     * @param ClientManagerInterface $clients Stores the applications.
     * @param ClientRules $rules What an application may be registered with.
     */
    public function __construct(private ClientManagerInterface $clients, private ClientRules $rules)
    {
    }

    /**
     * @param list<string> $addRedirectUri
     * @param list<string> $removeRedirectUri
     * @param list<string> $addGrantType
     * @param list<string> $removeGrantType
     * @param list<string> $addScope
     * @param list<string> $removeScope
     */
    public function __invoke(
        SymfonyStyle $io,
        #[Argument('The client identifier')]
        string $identifier,
        #[Option('A new name for the application')]
        ?string $name = null,
        #[Option('Address of the application\'s logo')]
        ?string $logoUrl = null,
        #[Option('Remove the application\'s logo')]
        bool $removeLogo = false,
        #[Option('Address of the application\'s web site')]
        ?string $homepageUrl = null,
        #[Option('Remove the application\'s web site')]
        bool $removeHomepage = false,
        #[Option('Allow a redirect URI')]
        array $addRedirectUri = [],
        #[Option('Stop allowing a redirect URI')]
        array $removeRedirectUri = [],
        #[Option('Allow a grant type')]
        array $addGrantType = [],
        #[Option('Stop allowing a grant type')]
        array $removeGrantType = [],
        #[Option('Allow a scope')]
        array $addScope = [],
        #[Option('Stop allowing a scope')]
        array $removeScope = [],
        #[Option('Let the application ask for access again')]
        bool $activate = false,
        #[Option('Stop the application from asking for access')]
        bool $deactivate = false,
    ): int {
        $client = $this->clients->find($identifier);
        if (!$client instanceof Client) {
            $io->error(sprintf('The OAuth application "%s" does not exist.', $identifier));

            return Command::FAILURE;
        }

        try {
            if ($activate && $deactivate) {
                throw new InvalidArgumentException('Cannot use --activate and --deactivate together.');
            }
            if (($logoUrl !== null && $removeLogo) || ($homepageUrl !== null && $removeHomepage)) {
                throw new InvalidArgumentException('Cannot set and remove the logo, or the web site, in the same call.');
            }
            $this->rules->assertGrantTypes($addGrantType);
            $this->rules->assertScopes($addScope);

            $client->setRedirectUris(...$this->change(RedirectUri::class, $client->getRedirectUris(), $addRedirectUri, $removeRedirectUri));
            $client->setGrants(...$this->change(Grant::class, $client->getGrants(), $addGrantType, $removeGrantType));
            $client->setScopes(...$this->change(Scope::class, $client->getScopes(), $addScope, $removeScope));
            if ($client->getRedirectUris() === []) {
                throw new InvalidArgumentException('An application needs at least one redirect URI.');
            }

            if ($logoUrl !== null) {
                $client->setLogoUrl($this->rules->webAddress($logoUrl, 'logo URL'));
            }
            if ($removeLogo) {
                $client->setLogoUrl(null);
            }
            if ($homepageUrl !== null) {
                $client->setHomepageUrl($this->rules->webAddress($homepageUrl, 'web site URL'));
            }
            if ($removeHomepage) {
                $client->setHomepageUrl(null);
            }
        } catch (InvalidArgumentException $error) {
            $io->error($error->getMessage());

            return Command::FAILURE;
        }

        if ($name !== null) {
            $client->setName($name);
        }
        if ($activate || $deactivate) {
            $client->setActive($activate);
        }

        $this->clients->save($client);

        $io->success('OAuth application updated.');

        return Command::SUCCESS;
    }

    /**
     * @template T of RedirectUri|Grant|Scope
     *
     * @param class-string<T> $model
     * @param list<\Stringable> $current
     * @param list<string> $add
     * @param list<string> $remove
     *
     * @return list<T>
     *
     * @throws InvalidArgumentException When a value is both added and removed.
     */
    private function change(string $model, array $current, array $add, array $remove): array
    {
        if (($both = array_intersect($add, $remove)) !== []) {
            throw new InvalidArgumentException(sprintf('Cannot add and remove "%s" in the same call.', implode('", "', $both)));
        }

        $kept = array_filter($current, static fn (\Stringable $value): bool => !in_array((string) $value, $remove, true));

        return array_values(array_merge($kept, array_map(static fn (string $value): object => new $model($value), $add)));
    }
}
