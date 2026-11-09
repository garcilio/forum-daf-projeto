<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\OAuth;

use App\Infrastructure\Http\OAuth\Client\Client;
use League\Bundle\OAuth2ServerBundle\Model\ClientInterface;

/**
 * ConsentClient
 *
 * What the consent screen shows about the application asking for access.
 *
 * @package App\Infrastructure\Http\OAuth
 */
final readonly class ConsentClient
{
    /**
     * @param string $identifier The client identifier.
     * @param string $name The name of the application.
     * @param string|null $logoUrl The application's logo, when it has one.
     * @param string|null $homepageUrl The application's web site, when it has one.
     * @param string|null $domain The host of the web site, to show under the name.
     */
    public function __construct(
        public string $identifier,
        public string $name,
        public ?string $logoUrl = null,
        public ?string $homepageUrl = null,
        public ?string $domain = null,
    ) {
    }

    /**
     * Describes an application for the consent screen. Only http(s) addresses are used.
     *
     * @param ClientInterface $client The application.
     *
     * @return self What to show about it.
     */
    public static function fromClient(ClientInterface $client): self
    {
        $logo = $client instanceof Client ? $client->getLogoUrl() : null;
        $homepage = $client instanceof Client ? $client->getHomepageUrl() : null;
        $homepage = $homepage !== null && ClientRules::isWebAddress($homepage) ? $homepage : null;

        return new self(
            $client->getIdentifier(),
            $client->getName(),
            $logo !== null && ClientRules::isWebAddress($logo) ? $logo : null,
            $homepage,
            $homepage === null ? null : (parse_url($homepage, PHP_URL_HOST) ?: null),
        );
    }
}
