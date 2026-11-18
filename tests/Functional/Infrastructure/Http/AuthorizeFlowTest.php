<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Functional\Infrastructure\Http;

use App\Domain\Identity\User;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\HashedPassword;
use App\Domain\Identity\User\UserId;
use App\Domain\Identity\UserRepository;
use App\Infrastructure\Security\SecurityUserProvider;
use App\Infrastructure\Http\OAuth\Client\Client;
use League\Bundle\OAuth2ServerBundle\Manager\ClientManagerInterface;
use League\Bundle\OAuth2ServerBundle\ValueObject\Grant;
use League\Bundle\OAuth2ServerBundle\ValueObject\RedirectUri;
use League\Bundle\OAuth2ServerBundle\ValueObject\Scope;
use Mockery;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

uses(WebTestCase::class);

afterEach(fn () => Mockery::close());

const OAUTH_EMAIL = 'john.doe@example.com';
const OAUTH_PASSWORD = 'a-long-enough-secret';
const OAUTH_REDIRECT = 'http://localhost:5173/callback';

/**
 * Creates a client with the public "forum-spa" application registered and john.doe@example.com
 * as the only registered user.
 */
function oauthBrowser(KernelBrowser $client): KernelBrowser
{
    // Keep the container (and the doubles set in it) across the requests of the test.
    $client->disableReboot();

    $user = Mockery::mock(User::class);
    $user->shouldReceive('userId')->andReturn(UserId::generate());
    $user->shouldReceive('name')->andReturn('John Doe');
    $user->shouldReceive('email')->andReturn(Email::fromString(OAUTH_EMAIL));
    $user->shouldReceive('password')->andReturn(
        HashedPassword::fromHash(password_hash(OAUTH_PASSWORD, PASSWORD_BCRYPT, ['cost' => 4])),
    );
    $user->shouldReceive('isAdmin')->andReturn(false);
    $user->shouldReceive('isBanned')->andReturn(false);
    $users = Mockery::mock(UserRepository::class);
    $users->shouldReceive('findByEmail')->andReturnUsing(
        fn (Email $email) => $email->value() === OAUTH_EMAIL ? $user : null,
    );
    $client->getContainer()->set(SecurityUserProvider::class, new SecurityUserProvider($users));

    $application = (new Client('Forum SPA', 'forum-spa', null))
        ->setHomepageUrl('https://spa.example.com')
        ->setLogoUrl('https://spa.example.com/logo.svg');
    $application->setRedirectUris(new RedirectUri(OAUTH_REDIRECT))
        ->setGrants(new Grant('authorization_code'), new Grant('refresh_token'))
        ->setScopes(new Scope('profile'), new Scope('forum:read'));
    $client->getContainer()->get(ClientManagerInterface::class)->save($application);

    return $client;
}

/**
 * The URL the SPA sends the browser to, with a PKCE challenge.
 */
function authorizeUrl(array $overrides = []): string
{
    $verifier = str_repeat('a', 64);
    $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

    return '/authorize?' . http_build_query($overrides + [
        'response_type' => 'code',
        'client_id' => 'forum-spa',
        'redirect_uri' => OAUTH_REDIRECT,
        'scope' => 'profile forum:read',
        'state' => 'xyz',
        'code_challenge' => $challenge,
        'code_challenge_method' => 'S256',
    ]);
}

function oauthSignIn(KernelBrowser $client): void
{
    $form = $client->request('GET', '/login')->selectButton('Sign in')->form([
        '_username' => OAUTH_EMAIL,
        '_password' => OAUTH_PASSWORD,
    ]);
    $client->submit($form);
}

it('sends a visitor to sign in before asking for consent', function () {
    $client = oauthBrowser(static::createClient());

    $client->request('GET', authorizeUrl());

    expect(parse_url($client->getResponse()->headers->get('Location'), PHP_URL_PATH))->toBe('/login');
});

it('comes back to the authorization request after signing in', function () {
    $client = oauthBrowser(static::createClient());
    $client->request('GET', authorizeUrl());

    oauthSignIn($client);

    $location = $client->getResponse()->headers->get('Location');
    expect(parse_url($location, PHP_URL_PATH))->toBe('/authorize')
        ->and($location)->toContain('client_id=forum-spa')->toContain('code_challenge=');
});

it('asks the signed in user to allow the application', function () {
    $client = oauthBrowser(static::createClient());
    oauthSignIn($client);

    $crawler = $client->request('GET', authorizeUrl());

    expect($client->getResponse()->getStatusCode())->toBe(200)
        ->and($client->getResponse()->headers->get('Content-Security-Policy'))->toBe("frame-ancestors 'none'")
        ->and($crawler->filter('h2')->text())->toContain('Forum SPA')
        ->and($crawler->filter('.consent__domain')->text())->toBe('spa.example.com')
        ->and($crawler->filter('img.consent__client-mark--logo')->attr('src'))->toBe('https://spa.example.com/logo.svg')
        ->and($crawler->filter('.scope__label')->extract(['_text']))->toBe(['Your profile', 'Read the forum'])
        ->and($crawler->filter('button[name="decision"]')->extract(['value']))->toEqualCanonicalizing(['approve', 'deny'])
        ->and($crawler->filter('input[name="_token"]'))->toHaveCount(1);
});

it('gives the application an authorization code when the user allows it', function () {
    $client = oauthBrowser(static::createClient());
    oauthSignIn($client);
    $crawler = $client->request('GET', authorizeUrl());

    $client->submit($crawler->selectButton('Allow')->form());

    $location = $client->getResponse()->headers->get('Location');
    parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
    expect(str_starts_with($location, OAUTH_REDIRECT . '?'))->toBeTrue()
        ->and($query['code'])->not->toBeEmpty()
        ->and($query['state'])->toBe('xyz');
});

it('tells the application when the user denies it', function () {
    $client = oauthBrowser(static::createClient());
    oauthSignIn($client);
    $crawler = $client->request('GET', authorizeUrl());

    $client->submit($crawler->selectButton('Deny')->form());

    $location = $client->getResponse()->headers->get('Location');
    parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
    expect(str_starts_with($location, OAUTH_REDIRECT . '?'))->toBeTrue()
        ->and($query['error'])->toBe('access_denied')
        ->and($query)->not->toHaveKey('code');
});

it('does not accept a decision posted without the consent token', function () {
    $client = oauthBrowser(static::createClient());
    oauthSignIn($client);

    $client->request('POST', authorizeUrl(), ['decision' => 'approve', '_token' => 'forged']);

    expect($client->getResponse()->getStatusCode())->toBe(422)
        ->and($client->getResponse()->headers->get('Location'))->toBeNull();
});

it('does not approve with a plain link', function () {
    $client = oauthBrowser(static::createClient());
    oauthSignIn($client);

    $client->request('GET', authorizeUrl(['decision' => 'approve']));

    expect($client->getResponse()->getStatusCode())->toBe(200)
        ->and($client->getResponse()->headers->get('Location'))->toBeNull();
});

it('requires a code challenge from a public application', function () {
    $client = oauthBrowser(static::createClient());
    oauthSignIn($client);

    $client->request('GET', authorizeUrl(['code_challenge' => null, 'code_challenge_method' => null]));

    expect($client->getResponse()->getStatusCode())->toBe(400)
        ->and($client->getResponse()->getContent())->toContain('Code challenge must be provided');
});

it('does not serve the api to a visitor without a token', function () {
    $client = static::createClient();

    $client->request('GET', '/api/anything', server: ['HTTP_AUTHORIZATION' => 'Bearer not-a-token']);

    expect($client->getResponse()->getStatusCode())->toBeIn([401, 404]);
});
