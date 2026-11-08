<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\OAuth;

use League\Bundle\OAuth2ServerBundle\Event\AuthorizationRequestResolveEvent;
use League\Bundle\OAuth2ServerBundle\OAuth2Events;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Twig\Environment;

/**
 * ConsentListener
 *
 * Asks the signed in user whether an application may act on their behalf. The first
 * request (GET) shows the consent screen, which posts back to the same URL: an approval
 * or a denial then resolves the authorization request.
 *
 * @package App\Infrastructure\Http\OAuth
 */
#[AsEventListener(event: OAuth2Events::AUTHORIZATION_REQUEST_RESOLVE)]
final readonly class ConsentListener
{
    public const string CSRF_TOKEN_ID = 'oauth_authorize';
    public const string APPROVE = 'approve';
    public const string DENY = 'deny';

    /**
     * @param RequestStack $requests Gives the request being authorized.
     * @param CsrfTokenManagerInterface $csrfTokens Protects the decision from forged posts.
     * @param Environment $twig Renders the consent screen.
     * @param ScopeDescriptions $scopes Describes the requested scopes.
     */
    public function __construct(
        private RequestStack $requests,
        private CsrfTokenManagerInterface $csrfTokens,
        private Environment $twig,
        private ScopeDescriptions $scopes,
    ) {
    }

    public function __invoke(AuthorizationRequestResolveEvent $event): void
    {
        $request = $this->requests->getCurrentRequest();
        $decision = $request?->isMethod('POST') ? (string) $request->request->get('decision') : '';
        $token = new CsrfToken(self::CSRF_TOKEN_ID, (string) $request?->request->get('_token'));

        if ($decision !== '' && $this->csrfTokens->isTokenValid($token) && in_array($decision, [self::APPROVE, self::DENY], true)) {
            $event->resolveAuthorization($decision === self::APPROVE);

            return;
        }

        $invalid = $decision !== '';

        $response = new Response(
            $this->twig->render('oauth/authorize.html.twig', [
                'client' => ConsentClient::fromClient($event->getClient()),
                'scopes' => $this->scopes->describe(array_map(strval(...), $event->getScopes())),
                'action' => $request?->getRequestUri(),
                'csrf_token' => $this->csrfTokens->getToken(self::CSRF_TOKEN_ID)->getValue(),
                'error' => $invalid ? 'Your session expired. Please review the request and try again.' : null,
            ]),
            $invalid ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK,
            [
                // The decision must not be framed by another site, nor cached
                'Content-Security-Policy' => "frame-ancestors 'none'",
                'Cache-Control' => 'no-store',
            ],
        );

        $event->setResponse($response);
    }
}
