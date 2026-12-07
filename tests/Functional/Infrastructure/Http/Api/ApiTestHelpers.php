<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Functional\Infrastructure\Http\Api;

use App\Application\Identity\GetUser\GetUser;
use App\Domain\Identity\User;
use App\Domain\Identity\User\Banishment;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\HashedPassword;
use App\Domain\Identity\User\UserId;
use App\Domain\Identity\UserRepository;
use App\Infrastructure\Http\OAuth\ApiUserProvider;
use App\Infrastructure\Http\OAuth\Client\Client;
use App\Infrastructure\Security\SecurityUserProvider;
use League\Bundle\OAuth2ServerBundle\Manager\ClientManagerInterface;
use League\Bundle\OAuth2ServerBundle\ValueObject\Grant;
use League\Bundle\OAuth2ServerBundle\ValueObject\RedirectUri;
use League\Bundle\OAuth2ServerBundle\ValueObject\Scope;
use Mockery;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

/*
 * What the functional tests of the API share: a browser with one registered user, and the
 * authorization code flow with PKCE that gets an access token for it. Load it with
 * require_once from the test files.
 */

const API_EMAIL = 'john.doe@example.com';
const API_PASSWORD = 'a-long-enough-secret';
const API_REDIRECT = 'http://localhost:5173/callback';
const API_VERIFIER = 'a-code-verifier-with-more-than-forty-three-characters-in-it';

/**
 * A browser where john.doe@example.com is the only registered user and the public
 * "forum-spa" application may ask for the profile, email, forum:read and forum:write scopes.
 *
 * @param bool $admin Whether the user is an admin.
 * @param object{banned: bool}|null $account Whether the user is banned, read every time it is asked, so a
 *                                           test can ban the user after the access token was issued.
 *
 * @return array{KernelBrowser, string} The browser and the user's identifier.
 */
function apiBrowser(KernelBrowser $browser, bool $admin = false, ?object $account = null): array
{
    $account ??= (object) ['banned' => false];

    // Keep the container (and the doubles set in it) across the requests of the test.
    $browser->disableReboot();

    $userId = UserId::generate();
    $user = Mockery::mock(User::class);
    $user->shouldReceive('userId')->andReturn($userId);
    $user->shouldReceive('name')->andReturn('John Doe');
    $user->shouldReceive('email')->andReturn(Email::fromString(API_EMAIL));
    $user->shouldReceive('password')->andReturn(
        HashedPassword::fromHash(password_hash(API_PASSWORD, PASSWORD_BCRYPT, ['cost' => 4])),
    );
    $user->shouldReceive('isAdmin')->andReturn($admin);
    $user->shouldReceive('isBanned')->andReturnUsing(fn () => $account->banned);
    $user->shouldReceive('banishment')->andReturnUsing(
        fn () => $account->banned ? Banishment::withReason('Spamming the forum') : null,
    );
    $users = Mockery::mock(UserRepository::class);
    $users->shouldReceive('findByEmail')->andReturnUsing(
        fn (Email $email) => $email->value() === API_EMAIL ? $user : null,
    );
    $users->shouldReceive('findById')->andReturnUsing(
        fn (UserId $id) => $id->equalsTo($userId) ? $user : null,
    );
    $container = $browser->getContainer();
    $container->set(SecurityUserProvider::class, new SecurityUserProvider($users));
    $container->set(ApiUserProvider::class, new ApiUserProvider($users));
    $container->set(GetUser::class, new GetUser($users));

    $application = new Client('Forum SPA', 'forum-spa', null);
    $application->setRedirectUris(new RedirectUri(API_REDIRECT))
        ->setGrants(new Grant('authorization_code'), new Grant('refresh_token'))
        ->setScopes(new Scope('profile'), new Scope('email'), new Scope('forum:read'), new Scope('forum:write'));
    $container->get(ClientManagerInterface::class)->save($application);

    return [$browser, $userId->value()];
}

function apiSignIn(KernelBrowser $browser): void
{
    $form = $browser->request('GET', '/login')->selectButton('Sign in')->form([
        '_username' => API_EMAIL,
        '_password' => API_PASSWORD,
    ]);
    $browser->submit($form);
}

/**
 * Runs the authorization code flow with PKCE, as the SPA would, and returns the access token.
 */
function apiAccessToken(KernelBrowser $browser, string $scope): string
{
    apiSignIn($browser);
    $challenge = rtrim(strtr(base64_encode(hash('sha256', API_VERIFIER, true)), '+/', '-_'), '=');
    $crawler = $browser->request('GET', '/authorize?' . http_build_query([
        'response_type' => 'code',
        'client_id' => 'forum-spa',
        'redirect_uri' => API_REDIRECT,
        'scope' => $scope,
        'state' => 'xyz',
        'code_challenge' => $challenge,
        'code_challenge_method' => 'S256',
    ]));
    $browser->submit($crawler->selectButton('Allow')->form());
    parse_str((string) parse_url($browser->getResponse()->headers->get('Location'), PHP_URL_QUERY), $query);

    // The bearer token is all the API gets to see: forget the web session.
    $browser->getCookieJar()->clear();
    $browser->request('POST', '/token', [
        'grant_type' => 'authorization_code',
        'client_id' => 'forum-spa',
        'redirect_uri' => API_REDIRECT,
        'code' => $query['code'],
        'code_verifier' => API_VERIFIER,
    ]);

    return json_decode($browser->getResponse()->getContent(), true)['access_token'];
}

function apiGet(KernelBrowser $browser, string $uri, ?string $token = null): array
{
    $browser->request('GET', $uri, server: $token ? ['HTTP_AUTHORIZATION' => 'Bearer ' . $token] : []);

    return json_decode($browser->getResponse()->getContent(), true);
}
