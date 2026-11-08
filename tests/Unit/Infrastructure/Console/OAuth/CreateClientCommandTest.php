<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Console\OAuth;

use App\Infrastructure\Console\OAuth\CreateClientCommand;
use App\Infrastructure\Http\OAuth\Client\Client;
use App\Infrastructure\Http\OAuth\ClientRules;
use League\Bundle\OAuth2ServerBundle\Manager\ClientManagerInterface;
use Mockery;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\PasswordHasher\PasswordHasherInterface;

arch('it is immutable')
    ->expect(CreateClientCommand::class)
    ->toBeFinal()
    ->toBeReadonly();

beforeEach(function () {
    $this->clients = Mockery::mock(ClientManagerInterface::class);
    $this->hasher = Mockery::mock(PasswordHasherInterface::class);

    $application = new Application();
    $application->addCommand(new CreateClientCommand(
        $this->clients,
        $this->hasher,
        new ClientRules(['profile', 'email', 'forum:read', 'forum:write']),
    ));
    $this->tester = new CommandTester($application->find('app:oauth:client:create'));
});

afterEach(fn () => Mockery::close());

it('registers a public application with the defaults', function () {
    $this->clients->shouldReceive('find')->once()->with('forum-spa')->andReturnNull();
    $this->hasher->shouldNotReceive('hash');
    $this->clients->shouldReceive('save')->once()->with(Mockery::on(function (Client $client) {
        return $client->getIdentifier() === 'forum-spa'
            && $client->getName() === 'Forum SPA'
            && $client->getSecret() === null
            && !$client->isConfidential()
            && $client->isActive()
            && array_map('strval', $client->getRedirectUris()) === ['http://localhost:5173/callback']
            && array_map('strval', $client->getGrants()) === ['authorization_code', 'refresh_token']
            && array_map('strval', $client->getScopes()) === ['profile']
            && $client->getLogoUrl() === null
            && $client->getHomepageUrl() === null;
    }));

    $result = $this->tester->run([
        'name' => 'Forum SPA',
        'identifier' => 'forum-spa',
        '--redirect-uri' => ['http://localhost:5173/callback'],
        '--public' => true,
    ]);

    expect($result->statusCode)->toBe(0)
        ->and($result->getDisplay())->toContain('OAuth application created.')->toContain('forum-spa')
        ->toContain('(none, public application)')->not->toContain('cannot be shown again');
});

it('registers a confidential application and shows its secret once', function () {
    $this->clients->shouldReceive('find')->once()->andReturnNull();
    $this->hasher->shouldReceive('hash')->once()->with(Mockery::on(fn (string $secret) => strlen($secret) === 64))->andReturn('hashed-secret');
    $this->clients->shouldReceive('save')->once()->with(Mockery::on(
        fn (Client $client) => $client->getSecret() === 'hashed-secret' && $client->isConfidential(),
    ));

    $result = $this->tester->run([
        'name' => 'Backend',
        'identifier' => 'backend',
        '--redirect-uri' => ['https://backend.example.com/cb'],
    ]);

    expect($result->statusCode)->toBe(0)
        ->and($result->getDisplay())->toContain('cannot be shown again')->not->toContain('hashed-secret');
});

it('stores the logo, the web site and the chosen grants and scopes', function () {
    $this->clients->shouldReceive('find')->andReturnNull();
    $this->clients->shouldReceive('save')->once()->with(Mockery::on(
        fn (Client $client) => $client->getLogoUrl() === 'https://spa.example.com/logo.svg'
            && $client->getHomepageUrl() === 'https://spa.example.com'
            && array_map('strval', $client->getGrants()) === ['authorization_code']
            && array_map('strval', $client->getScopes()) === ['profile', 'forum:read']
            && $client->isPlainTextPkceAllowed(),
    ));

    $result = $this->tester->run([
        'name' => 'Forum SPA',
        'identifier' => 'forum-spa',
        '--redirect-uri' => ['http://localhost:5173/callback'],
        '--grant-type' => ['authorization_code'],
        '--scope' => ['profile', 'forum:read'],
        '--public' => true,
        '--allow-plain-text-pkce' => true,
        '--logo-url' => 'https://spa.example.com/logo.svg',
        '--homepage-url' => 'https://spa.example.com',
    ]);

    expect($result->statusCode)->toBe(0);
});

it('generates an identifier when none is given', function () {
    $this->clients->shouldReceive('find')->once()->with(Mockery::pattern('/^[0-9a-f]{32}$/'))->andReturnNull();
    $this->clients->shouldReceive('save')->once();

    $result = $this->tester->run(['name' => 'Anonymous', '--redirect-uri' => ['http://localhost/cb'], '--public' => true]);

    expect($result->statusCode)->toBe(0);
});

it('refuses what it should not register', function (array $input, string $message) {
    $this->clients->shouldReceive('find')->andReturnNull();
    $this->clients->shouldNotReceive('save');

    $result = $this->tester->run($input + ['name' => 'Forum SPA', 'identifier' => 'forum-spa', '--public' => true]);

    expect($result->statusCode)->toBe(1)->and($result->getDisplay())->toContain($message);
})->with([
    'no redirect uri' => [[], 'Give at least one --redirect-uri.'],
    'a grant that is not served' => [['--redirect-uri' => ['http://localhost/cb'], '--grant-type' => ['password']], 'is not served'],
    'a scope that does not exist' => [['--redirect-uri' => ['http://localhost/cb'], '--scope' => ['admin']], 'does not exist'],
    'a logo that is not a web address' => [['--redirect-uri' => ['http://localhost/cb'], '--logo-url' => 'javascript:alert(1)'], 'logo URL must be an http or https URL'],
    'a web site that is not a web address' => [['--redirect-uri' => ['http://localhost/cb'], '--homepage-url' => 'ftp://x.example'], 'web site URL must be an http or https URL'],
    'an identifier with strange characters' => [['identifier' => 'bad id!', '--redirect-uri' => ['http://localhost/cb']], 'The identifier may only have'],
]);

it('refuses an identifier that is taken', function () {
    $this->clients->shouldReceive('find')->once()->with('forum-spa')->andReturn(new Client('Other', 'forum-spa', null));
    $this->clients->shouldNotReceive('save');

    $result = $this->tester->run(['name' => 'Forum SPA', 'identifier' => 'forum-spa', '--redirect-uri' => ['http://localhost/cb']]);

    expect($result->statusCode)->toBe(1)->and($result->getDisplay())->toContain('already exists');
});
