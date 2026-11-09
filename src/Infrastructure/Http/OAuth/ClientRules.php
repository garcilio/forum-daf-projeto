<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\OAuth;

use InvalidArgumentException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * ClientRules
 *
 * What an OAuth application may be registered with. The rules follow the server's
 * configuration: only the authorization code and refresh token grants are served, and
 * only the configured scopes exist.
 *
 * @package App\Infrastructure\Http\OAuth
 */
final readonly class ClientRules
{
    public const array GRANT_TYPES = ['authorization_code', 'refresh_token'];

    /**
     * @param list<string> $scopes The scopes the server knows.
     */
    public function __construct(
        #[Autowire(param: 'app.oauth.scopes')]
        private array $scopes,
    ) {
    }

    /**
     * Tells whether the address is an http(s) URL.
     */
    public static function isWebAddress(string $address): bool
    {
        return in_array(parse_url($address, PHP_URL_SCHEME), ['http', 'https'], true)
            && (parse_url($address, PHP_URL_HOST) ?? '') !== ''
            && strlen($address) <= 2048;
    }

    /**
     * @throws InvalidArgumentException When the address is not an http(s) URL.
     */
    public function webAddress(string $address, string $what): string
    {
        if (!self::isWebAddress($address)) {
            throw new InvalidArgumentException(sprintf('The %s must be an http or https URL, "%s" is not.', $what, $address));
        }

        return $address;
    }

    /**
     * @param list<string> $grantTypes
     *
     * @throws InvalidArgumentException When a grant type is not served.
     */
    public function assertGrantTypes(array $grantTypes): void
    {
        foreach ($grantTypes as $grantType) {
            if (!in_array($grantType, self::GRANT_TYPES, true)) {
                throw new InvalidArgumentException(sprintf(
                    'The grant type "%s" is not served. Use one of: %s.',
                    $grantType,
                    implode(', ', self::GRANT_TYPES),
                ));
            }
        }
    }

    /**
     * @param list<string> $scopes
     *
     * @throws InvalidArgumentException When a scope does not exist.
     */
    public function assertScopes(array $scopes): void
    {
        foreach ($scopes as $scope) {
            if (!in_array($scope, $this->scopes, true)) {
                throw new InvalidArgumentException(sprintf(
                    'The scope "%s" does not exist. Use one of: %s.',
                    $scope,
                    implode(', ', $this->scopes),
                ));
            }
        }
    }
}
