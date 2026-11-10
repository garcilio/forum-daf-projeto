<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Api;

use App\Application\Identity\GetUser\GetUser;
use App\Application\Identity\GetUser\GetUserQuery;
use App\Infrastructure\Http\Api\Users\UserResources;
use App\Infrastructure\Security\SecurityUser;
use Slick\JSONAPI\Document\DocumentEncoder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * MeController
 *
 * Shows the user the access token was issued for. The name needs the `profile` scope and
 * the email address also needs the `email` scope.
 *
 * @package App\Infrastructure\Http\Api
 */
final class MeController extends AbstractController
{
    public function __construct(
        private readonly GetUser $getUser,
        private readonly DocumentEncoder $encoder,
    ) {
    }

    #[Route('/api/me', name: 'api_me', methods: ['GET'])]
    #[IsGranted('ROLE_OAUTH2_PROFILE')]
    public function __invoke(#[CurrentUser] SecurityUser $user): Response
    {
        $resource = UserResources::of(
            ($this->getUser)(new GetUserQuery($user->userId())),
            $this->isGranted('ROLE_OAUTH2_EMAIL'),
        );

        return new Response(
            $this->encoder->encode($resource),
            Response::HTTP_OK,
            ['Content-Type' => 'application/vnd.api+json', 'Cache-Control' => 'no-store'],
        );
    }
}
