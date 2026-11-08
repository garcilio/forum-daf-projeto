<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Console\OAuth;

use App\Infrastructure\Console\OAuth\UpdateClientCommand;
use App\Infrastructure\Http\OAuth\Client\Client;
use App\Infrastructure\Http\OAuth\ClientRules;
use League\Bundle\OAuth2ServerBundle\Manager\ClientManagerInterface;
use League\Bundle\OAuth2ServerBundle\ValueObject\Grant;
use League\Bundle\OAuth2ServerBundle\ValueObject\RedirectUri;
use League\Bundle\OAuth2ServerBundle\ValueObject\Scope;
use Mockery;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

arch('it is immutable')
    ->expect(UpdateClientCommand::class)
    ->toBeFinal()
    ->toBeReadonly();

beforeEach(function () {
    $this->clients = Mockery::mock(ClientManagerInterface::class);

    $application = new Application();
    $application->addCommand(new UpdateClientCommand(
        $this->clients,
        new ClientRules(['profile', 'email', 'forum:read', 'forum:write']),
    ));
    $this->tester = new CommandTester($application->find('app:oauth:client:update'));

    $this->client = (new Client('Forum SPA', 'forum-spa', null))
        ->setLogoUrl('https://spa.example.com/old.svg')
        ->setHomepageUrl('https://spa.example.com');
    $this->client->setRedirectUris(new RedirectUri('http://localhost:5173/callback'))
        ->setGrants(new Grant('authorization_code'))
        ->setScopes(new Scope('profile'));
    $this->clients->shouldReceive('find')->with('forum-spa')->andReturn($this->client);
    $this->clients->shouldReceive('find')->with('missing')->andReturnNull();
});

afterEach(fn () => Mockery::close());

it('changes the name, the logo and the web site', function () {
    $this->clients->shouldReceive('save')->once()->with($this->client);

    $result = $this->tester->run([
        'identifier' => 'forum-spa',
        '--name' => 'Forum App',
        '--logo-url' => 'https://spa.example.com/new.svg',
        '--homepage-url' => 'https://app.example.com',
    ]);

    expect($result->statusCode)->toBe(0)->and($result->getDisplay())->toContain('OAuth application updated.')
        ->and($this->client->getName())->toBe('Forum App')
        ->and($this->client->getLogoUrl())->toBe('https://spa.example.com/new.svg')
        ->and($this->client->getHomepageUrl())->toBe('https://app.example.com');
});

it('leaves everything else as it was', function () {
    $this->clients->shouldReceive('save')->once();

    $this->tester->run(['identifier' => 'forum-spa', '--name' => 'Forum App']);

    expect($this->client->getLogoUrl())->toBe('https://spa.example.com/old.svg')
        ->and($this->client->getHomepageUrl())->toBe('https://spa.example.com')
        ->and(array_map('strval', $this->client->getScopes()))->toBe(['profile'])
        ->and($this->client->isActive())->toBeTrue();
});

it('removes the logo and the web site', function () {
    $this->clients->shouldReceive('save')->once();

    $this->tester->run(['identifier' => 'forum-spa', '--remove-logo' => true, '--remove-homepage' => true]);

    expect($this->client->getLogoUrl())->toBeNull()->and($this->client->getHomepageUrl())->toBeNull();
});

it('adds and removes redirect URIs, grant types and scopes', function () {
    $this->clients->shouldReceive('save')->once();

    $result = $this->tester->run([
        'identifier' => 'forum-spa',
        '--add-redirect-uri' => ['https://spa.example.com/callback'],
        '--remove-redirect-uri' => ['http://localhost:5173/callback'],
        '--add-grant-type' => ['refresh_token'],
        '--add-scope' => ['forum:read'],
        '--remove-scope' => ['profile'],
    ]);

    expect($result->statusCode)->toBe(0)
        ->and(array_map('strval', $this->client->getRedirectUris()))->toBe(['https://spa.example.com/callback'])
        ->and(array_map('strval', $this->client->getGrants()))->toBe(['authorization_code', 'refresh_token'])
        ->and(array_map('strval', $this->client->getScopes()))->toBe(['forum:read']);
});

it('deactivates and activates the application', function () {
    $this->clients->shouldReceive('save')->twice();

    $this->tester->run(['identifier' => 'forum-spa', '--deactivate' => true]);
    expect($this->client->isActive())->toBeFalse();

    $this->tester->run(['identifier' => 'forum-spa', '--activate' => true]);
    expect($this->client->isActive())->toBeTrue();
});

it('refuses what it should not change', function (array $input, string $message) {
    $this->clients->shouldNotReceive('save');

    $result = $this->tester->run(['identifier' => 'forum-spa'] + $input);

    expect($result->statusCode)->toBe(1)->and($result->getDisplay())->toContain($message);
})->with([
    'activate and deactivate together' => [['--activate' => true, '--deactivate' => true], 'Cannot use --activate and --deactivate together.'],
    'setting and removing the logo' => [['--logo-url' => 'https://a.example/x.svg', '--remove-logo' => true], 'Cannot set and remove'],
    'a logo that is not a web address' => [['--logo-url' => 'javascript:alert(1)'], 'logo URL must be an http or https URL'],
    'adding and removing the same scope' => [['--add-scope' => ['email'], '--remove-scope' => ['email']], 'Cannot add and remove "email"'],
    'a grant that is not served' => [['--add-grant-type' => ['password']], 'is not served'],
    'a scope that does not exist' => [['--add-scope' => ['admin']], 'does not exist'],
    'leaving no redirect uri' => [['--remove-redirect-uri' => ['http://localhost:5173/callback']], 'at least one redirect URI'],
]);

it('says when the application does not exist', function () {
    $this->clients->shouldNotReceive('save');

    $result = $this->tester->run(['identifier' => 'missing', '--name' => 'x']);

    expect($result->statusCode)->toBe(1)->and($result->getDisplay())->toContain('does not exist');
});
