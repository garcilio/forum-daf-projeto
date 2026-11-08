<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\OAuth\Client;

use Doctrine\ORM\Mapping as ORM;
use League\Bundle\OAuth2ServerBundle\Model\AbstractClient;

/**
 * Client
 *
 * An application that asks users for access. It is the bundle's client plus what the
 * consent screen shows about the application: a logo and a web site.
 *
 * @package App\Infrastructure\Http\OAuth\Client
 */
#[ORM\Entity]
#[ORM\Table(name: 'oauth2_client')]
class Client extends AbstractClient
{
    #[ORM\Id]
    #[ORM\Column(type: 'string', length: 32)]
    protected string $identifier;

    #[ORM\Column(name: 'logo_url', type: 'string', length: 2048, nullable: true)]
    private ?string $logoUrl = null;

    #[ORM\Column(name: 'homepage_url', type: 'string', length: 2048, nullable: true)]
    private ?string $homepageUrl = null;

    /**
     * @return string|null The address of the application's logo.
     */
    public function getLogoUrl(): ?string
    {
        return $this->logoUrl;
    }

    /**
     * @param string|null $logoUrl The address of the application's logo.
     */
    public function setLogoUrl(?string $logoUrl): static
    {
        $this->logoUrl = $logoUrl;

        return $this;
    }

    /**
     * @return string|null The address of the application's web site.
     */
    public function getHomepageUrl(): ?string
    {
        return $this->homepageUrl;
    }

    /**
     * @param string|null $homepageUrl The address of the application's web site.
     */
    public function setHomepageUrl(?string $homepageUrl): static
    {
        $this->homepageUrl = $homepageUrl;

        return $this;
    }
}
