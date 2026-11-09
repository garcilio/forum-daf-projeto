<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\OAuth;

use App\Infrastructure\Security\SecurityUser;
use League\Bundle\OAuth2ServerBundle\Converter\UserConverter;
use League\Bundle\OAuth2ServerBundle\Converter\UserConverterInterface;
use League\Bundle\OAuth2ServerBundle\Entity\User as OAuthUser;
use League\OAuth2\Server\Entities\UserEntityInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * UserIdConverter
 *
 * Makes the domain's UserId the subject of the tokens the server issues. The bundle would
 * use the security identifier, which for a signed in user is the email address.
 *
 * @package App\Infrastructure\Http\OAuth
 */
#[AsAlias(UserConverterInterface::class)]
final readonly class UserIdConverter implements UserConverterInterface
{
    /**
     * @param UserConverter $fallback Converts the users that are not a SecurityUser.
     */
    public function __construct(private UserConverter $fallback)
    {
    }

    /**
     * @inheritDoc
     */
    public function toLeague(UserInterface $user): UserEntityInterface
    {
        if (!$user instanceof SecurityUser) {
            return $this->fallback->toLeague($user);
        }

        $entity = new OAuthUser();
        $entity->setIdentifier($user->userId());

        return $entity;
    }
}
