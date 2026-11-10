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
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\HashedPassword;
use App\Domain\Identity\User\UserId;
use App\Domain\Identity\UserRepository;
use App\Infrastructure\Http\OAuth\ApiUserProvider;
use App\Infrastructure\Http\OAuth\Client\Client;
use App\Infrastructure\Security\SecurityUserProvider;
use League\Bundle\OAuth2ServerBundle\Manager\AccessTokenManagerInterface;
use League\Bundle\OAuth2ServerBundle\Manager\ClientManagerInterface;
use League\Bundle\OAuth2ServerBundle\ValueObject\Grant;
use League\Bundle\OAuth2ServerBundle\ValueObject\RedirectUri;
use League\Bundle\OAuth2ServerBundle\ValueObject\Scope;
use Mockery;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

uses(WebTestCase::class);

afterEach(fn () => Mockery::close());

const API_EMAIL = 'john.doe@example.com';
const API_PASSWORD = 'a-long-enough-secret';
const API_REDIRECT = 'http://localhost:5173/callback';
const API_VERIFIER = 'a-code-verifier-with-more-than-forty-three-characters-in-it';

/**
 * A browser where john.doe@example.com is the only registered user and the public
 * "forum-spa" application may ask for the profile, email and forum:read scopes.
 *
 * @return array{KernelBrowser, string} The browser and the user's identifier.
 */
function apiBrowser(KernelBrowser $browser): array
{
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
    $user->shouldReceive('isAdmin')->andReturn(false);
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
        ->setScopes(new Scope('profile'), new Scope('email'), new Scope('forum:read'));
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

it('exchanges the authorization code for an access token and a refresh token', function () {
    [$browser] = apiBrowser(static::createClient());
    apiSignIn($browser);
    $challenge = rtrim(strtr(base64_encode(hash('sha256', API_VERIFIER, true)), '+/', '-_'), '=');
    $crawler = $browser->request('GET', '/authorize?' . http_build_query([
        'response_type' => 'code', 'client_id' => 'forum-spa', 'redirect_uri' => API_REDIRECT,
        'scope' => 'profile', 'code_challenge' => $challenge, 'code_challenge_method' => 'S256',
    ]));
    $browser->submit($crawler->selectButton('Allow')->form());
    parse_str((string) parse_url($browser->getResponse()->headers->get('Location'), PHP_URL_QUERY), $query);

    $browser->request('POST', '/token', [
        'grant_type' => 'authorization_code', 'client_id' => 'forum-spa', 'redirect_uri' => API_REDIRECT,
        'code' => $query['code'], 'code_verifier' => API_VERIFIER,
    ]);

    $token = json_decode($browser->getResponse()->getContent(), true);
    expect($browser->getResponse()->getStatusCode())->toBe(200)
        ->and($token['token_type'])->toBe('Bearer')
        ->and($token['access_token'])->not->toBeEmpty()
        ->and($token['refresh_token'])->not->toBeEmpty();
});

it('refuses the authorization code when the code verifier is wrong', function () {
    [$browser] = apiBrowser(static::createClient());
    apiSignIn($browser);
    $challenge = rtrim(strtr(base64_encode(hash('sha256', API_VERIFIER, true)), '+/', '-_'), '=');
    $crawler = $browser->request('GET', '/authorize?' . http_build_query([
        'response_type' => 'code', 'client_id' => 'forum-spa', 'redirect_uri' => API_REDIRECT,
        'scope' => 'profile', 'code_challenge' => $challenge, 'code_challenge_method' => 'S256',
    ]));
    $browser->submit($crawler->selectButton('Allow')->form());
    parse_str((string) parse_url($browser->getResponse()->headers->get('Location'), PHP_URL_QUERY), $query);

    $browser->request('POST', '/token', [
        'grant_type' => 'authorization_code', 'client_id' => 'forum-spa', 'redirect_uri' => API_REDIRECT,
        'code' => $query['code'], 'code_verifier' => str_repeat('b', 64),
    ]);

    expect($browser->getResponse()->getStatusCode())->toBe(400);
});

it('shows the user the access token was issued to as a JSON:API document', function () {
    [$browser, $userId] = apiBrowser(static::createClient());
    $token = apiAccessToken($browser, 'profile');

    $document = apiGet($browser, '/api/me', $token);

    expect($browser->getResponse()->getStatusCode())->toBe(200)
        ->and($browser->getResponse()->headers->get('Content-Type'))->toBe('application/vnd.api+json')
        ->and($browser->getResponse()->headers->get('Cache-Control'))->toContain('no-store')
        ->and($document)->toBe([
            'jsonapi' => ['version' => '1.1'],
            'data' => [
                'type' => 'users',
                'id' => $userId,
                'attributes' => ['name' => 'John Doe'],
            ],
        ]);
});

it('shows the email address only when the token has the email scope', function () {
    [$browser] = apiBrowser(static::createClient());
    $token = apiAccessToken($browser, 'profile email');

    $document = apiGet($browser, '/api/me', $token);

    expect($document['data']['attributes'])->toBe(['name' => 'John Doe', 'email' => API_EMAIL]);
});

it('does not serve a token without the profile scope', function () {
    [$browser] = apiBrowser(static::createClient());
    $token = apiAccessToken($browser, 'forum:read');

    $document = apiGet($browser, '/api/me', $token);

    expect($browser->getResponse()->getStatusCode())->toBe(403)
        ->and($browser->getResponse()->headers->get('Content-Type'))->toBe('application/vnd.api+json')
        ->and($document['jsonapi'])->toBe(['version' => '1.1'])
        ->and($document['errors'][0]['status'])->toBe('403')
        ->and($document['errors'][0]['title'])->toBe('Forbidden');
});

it('asks a caller without a token to authenticate', function () {
    [$browser] = apiBrowser(static::createClient());

    $document = apiGet($browser, '/api/me');

    expect($browser->getResponse()->getStatusCode())->toBe(401)
        ->and($browser->getResponse()->headers->get('WWW-Authenticate'))->toBe('Bearer')
        ->and($browser->getResponse()->headers->get('Content-Type'))->toBe('application/vnd.api+json')
        ->and($document['errors'][0]['status'])->toBe('401');
});

it('refuses a token that was not issued by this server', function () {
    [$browser] = apiBrowser(static::createClient());

    $document = apiGet($browser, '/api/me', 'not-a-token');

    expect($browser->getResponse()->getStatusCode())->toBe(401)
        ->and($browser->getResponse()->headers->get('Content-Type'))->toBe('application/vnd.api+json')
        ->and($document['errors'][0]['title'])->toBe('Unauthorized');
});

it('does not accept the web session instead of a token', function () {
    [$browser] = apiBrowser(static::createClient());
    apiSignIn($browser);

    apiGet($browser, '/api/me');

    expect($browser->getResponse()->getStatusCode())->toBe(401);
});

it('answers an unknown address as a JSON:API error', function () {
    [$browser] = apiBrowser(static::createClient());
    $token = apiAccessToken($browser, 'profile');

    $document = apiGet($browser, '/api/nothing-here', $token);

    expect($browser->getResponse()->getStatusCode())->toBe(404)
        ->and($browser->getResponse()->headers->get('Content-Type'))->toBe('application/vnd.api+json')
        ->and($document['errors'][0]['status'])->toBe('404');
});

it('does not serve the user of a revoked token', function () {
    [$browser] = apiBrowser(static::createClient());
    $token = apiAccessToken($browser, 'profile');
    $tokens = $browser->getContainer()->get(AccessTokenManagerInterface::class);
    $identifier = json_decode(base64_decode(strtr(explode('.', $token)[1], '-_', '+/')), true)['jti'];
    $accessToken = $tokens->find($identifier);
    $accessToken->revoke();
    $tokens->save($accessToken);

    apiGet($browser, '/api/me', $token);

    expect($browser->getResponse()->getStatusCode())->toBe(401);
});
