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
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\PasswordHasher\PasswordHasherInterface;

/**
 * CreateClientCommand
 *
 * Registers an application that may ask users for access. It does what the bundle's
 * league:oauth2-server:create-client does (same manager, same secret hashing), and adds the
 * logo and the web site the consent screen shows.
 *
 * @package App\Infrastructure\Console\OAuth
 */
#[AsCommand(name: 'app:oauth:client:create', description: 'Registers an OAuth application')]
final readonly class CreateClientCommand
{
    private const string IDENTIFIER_PATTERN = '/^[A-Za-z0-9._-]{1,32}$/';

    /**
     * @param ClientManagerInterface $clients Stores the applications.
     * @param PasswordHasherInterface $secretHasher Hashes the secret of confidential applications.
     * @param ClientRules $rules What an application may be registered with.
     */
    public function __construct(
        private ClientManagerInterface $clients,
        #[Autowire(service: 'league.oauth2_server.password_hasher')]
        private PasswordHasherInterface $secretHasher,
        private ClientRules $rules,
    ) {
    }

    /**
     * @param list<string> $redirectUri
     * @param list<string> $grantType
     * @param list<string> $scope
     */
    public function __invoke(
        SymfonyStyle $io,
        #[Argument('The name of the application, shown on the consent screen')]
        string $name,
        #[Argument('The client identifier (letters, digits, ".", "_" and "-", up to 32); generated when omitted')]
        ?string $identifier = null,
        #[Option('Where users are sent back to (repeat for more than one)')]
        array $redirectUri = [],
        #[Option('Grant types the application may use (default: authorization_code and refresh_token)')]
        array $grantType = [],
        #[Option('Scopes the application may ask for (default: profile)')]
        array $scope = [],
        #[Option('A public application has no secret, like a single page app (PKCE is required)')]
        bool $public = false,
        #[Option('Allow the "plain" PKCE challenge method')]
        bool $allowPlainTextPkce = false,
        #[Option('Address of the application\'s logo')]
        ?string $logoUrl = null,
        #[Option('Address of the application\'s web site')]
        ?string $homepageUrl = null,
    ): int {
        $identifier ??= bin2hex(random_bytes(16));
        $grantType = $grantType === [] ? ClientRules::GRANT_TYPES : $grantType;
        $scope = $scope === [] ? ['profile'] : $scope;

        try {
            if (preg_match(self::IDENTIFIER_PATTERN, $identifier) !== 1) {
                throw new InvalidArgumentException('The identifier may only have letters, digits, ".", "_" and "-", up to 32 characters.');
            }
            if ($this->clients->find($identifier) !== null) {
                throw new InvalidArgumentException(sprintf('An OAuth application with the identifier "%s" already exists.', $identifier));
            }
            if ($redirectUri === []) {
                throw new InvalidArgumentException('Give at least one --redirect-uri.');
            }
            $this->rules->assertGrantTypes($grantType);
            $this->rules->assertScopes($scope);

            $secret = $public ? null : bin2hex(random_bytes(32));
            $client = (new Client($name, $identifier, $secret === null ? null : $this->secretHasher->hash($secret)))
                ->setLogoUrl($logoUrl === null ? null : $this->rules->webAddress($logoUrl, 'logo URL'))
                ->setHomepageUrl($homepageUrl === null ? null : $this->rules->webAddress($homepageUrl, 'web site URL'));
            $client->setActive(true)
                ->setAllowPlainTextPkce($allowPlainTextPkce)
                ->setRedirectUris(...array_map(static fn (string $uri): RedirectUri => new RedirectUri($uri), $redirectUri))
                ->setGrants(...array_map(static fn (string $grant): Grant => new Grant($grant), $grantType))
                ->setScopes(...array_map(static fn (string $one): Scope => new Scope($one), $scope));
        } catch (InvalidArgumentException $error) {
            $io->error($error->getMessage());

            return Command::FAILURE;
        }

        $this->clients->save($client);

        $io->success('OAuth application created.');
        $io->definitionList(
            ['Name' => $name],
            ['Identifier' => $identifier],
            ['Secret' => $secret ?? '(none, public application)'],
        );
        if ($secret !== null) {
            $io->warning('Store the secret now: it is hashed and cannot be shown again.');
        }

        return Command::SUCCESS;
    }
}
