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
use Mockery;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

uses(WebTestCase::class);

afterEach(fn () => Mockery::close());

const LOGIN_EMAIL = 'john.doe@example.com';
const LOGIN_PASSWORD = 'a-long-enough-secret';

/**
 * Creates a client whose only registered user is john.doe@example.com.
 */
function clientWithRegisteredUser(KernelBrowser $client): KernelBrowser
{
    // Keep the container (and the test double set in it) across the requests of the test.
    $client->disableReboot();

    $user = Mockery::mock(User::class);
    $user->shouldReceive('userId')->andReturn(UserId::generate());
    $user->shouldReceive('name')->andReturn('John Doe');
    $user->shouldReceive('email')->andReturn(Email::fromString(LOGIN_EMAIL));
    $user->shouldReceive('password')->andReturn(
        HashedPassword::fromHash(password_hash(LOGIN_PASSWORD, PASSWORD_BCRYPT, ['cost' => 4])),
    );
    $user->shouldReceive('isAdmin')->andReturn(false);

    $users = Mockery::mock(UserRepository::class);
    $users->shouldReceive('findByEmail')->andReturnUsing(
        fn (Email $email) => $email->value() === LOGIN_EMAIL ? $user : null,
    );
    $client->getContainer()->set(SecurityUserProvider::class, new SecurityUserProvider($users));

    return $client;
}

/**
 * Returns the path the last response redirects to, whether the location is absolute or not.
 */
function redirectPath(KernelBrowser $client): ?string
{
    $location = $client->getResponse()->headers->get('Location');

    return $location === null ? null : parse_url($location, PHP_URL_PATH);
}

/**
 * Fills in and submits the sign in form.
 */
function signIn(KernelBrowser $client, string $email, string $password, bool $remember = false): Crawler
{
    $form = $client->request('GET', '/login')->selectButton('Sign in')->form([
        '_username' => $email,
        '_password' => $password,
    ]);
    if ($remember) {
        $form['_remember_me']->tick();
    }

    return $client->submit($form);
}

it('shows the sign in form', function () {
    $client = static::createClient();

    $crawler = $client->request('GET', '/login');

    expect($client->getResponse()->getStatusCode())->toBe(200)
        ->and($crawler->filter('input[name="_username"]'))->toHaveCount(1)
        ->and($crawler->filter('input[name="_password"][type="password"]'))->toHaveCount(1)
        ->and($crawler->filter('input[name="_csrf_token"]'))->toHaveCount(1);
});

it('signs the user in and goes to the home page', function () {
    $client = clientWithRegisteredUser(static::createClient());

    signIn($client, 'John.Doe@Example.com', LOGIN_PASSWORD);

    expect(redirectPath($client))->toBe('/');

    $client->followRedirect();

    expect($client->getResponse()->getContent())->toContain('Sign out')->toContain('John Doe');
});

it('refuses a wrong password', function () {
    $client = clientWithRegisteredUser(static::createClient());

    signIn($client, LOGIN_EMAIL, 'the-wrong-password');

    expect(redirectPath($client))->toBe('/login');

    $client->followRedirect();

    expect($client->getResponse()->getContent())->toContain('Invalid credentials.')->toContain(LOGIN_EMAIL)
        ->not->toContain('Sign out');
});

it('does not tell an unknown email from a wrong password', function () {
    $client = clientWithRegisteredUser(static::createClient());

    signIn($client, 'nobody@example.com', LOGIN_PASSWORD);
    $client->followRedirect();

    expect($client->getResponse()->getContent())->toContain('Invalid credentials.');
});

it('refuses a form without a valid CSRF token', function () {
    $client = clientWithRegisteredUser(static::createClient());
    $form = $client->request('GET', '/login')->selectButton('Sign in')->form([
        '_username' => LOGIN_EMAIL,
        '_password' => LOGIN_PASSWORD,
        '_csrf_token' => 'forged',
    ]);

    $client->submit($form);
    $client->followRedirect();

    expect($client->getResponse()->getContent())->toContain('Invalid CSRF token.')->not->toContain('Sign out');
});

it('remembers the user when asked to', function () {
    $client = clientWithRegisteredUser(static::createClient());

    signIn($client, LOGIN_EMAIL, LOGIN_PASSWORD, remember: true);

    expect($client->getCookieJar()->get('REMEMBERME'))->not->toBeNull();
});

it('does not remember the user otherwise', function () {
    $client = clientWithRegisteredUser(static::createClient());

    signIn($client, LOGIN_EMAIL, LOGIN_PASSWORD);

    expect($client->getCookieJar()->get('REMEMBERME'))->toBeNull();
});

it('signs the user out', function () {
    $client = clientWithRegisteredUser(static::createClient());
    signIn($client, LOGIN_EMAIL, LOGIN_PASSWORD);
    $client->followRedirect();

    $client->request('GET', '/logout');

    expect(redirectPath($client))->toBe('/');

    $client->followRedirect();

    expect($client->getResponse()->getContent())->toContain('Sign in')->not->toContain('Sign out');
});
