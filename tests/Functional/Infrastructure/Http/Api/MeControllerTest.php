<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Functional\Infrastructure\Http\Api;

use League\Bundle\OAuth2ServerBundle\Manager\AccessTokenManagerInterface;
use Mockery;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

require_once __DIR__ . '/ApiTestHelpers.php';

uses(WebTestCase::class);

afterEach(fn () => Mockery::close());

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

it('stops serving the access token of a user that is banned after it was issued', function () {
    $account = (object) ['banned' => false];
    [$browser] = apiBrowser(static::createClient(), account: $account);
    $token = apiAccessToken($browser, 'profile');

    apiGet($browser, '/api/me', $token);
    expect($browser->getResponse()->getStatusCode())->toBe(200);

    $account->banned = true;
    apiGet($browser, '/api/me', $token);

    expect($browser->getResponse()->getStatusCode())->toBe(401);
});
