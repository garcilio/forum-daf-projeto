<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Http\OAuth;

use App\Infrastructure\Http\OAuth\Client\Client;
use App\Infrastructure\Http\OAuth\ClientRules;
use App\Infrastructure\Http\OAuth\ConsentClient;
use League\Bundle\OAuth2ServerBundle\Model\ClientInterface;
use Mockery;

arch('it is immutable')
    ->expect(ConsentClient::class)
    ->toBeFinal()
    ->toBeReadonly();

afterEach(fn () => Mockery::close());

it('shows the logo, the web site and its domain of an application', function () {
    $client = (new Client('Forum SPA', 'forum-spa', null))
        ->setLogoUrl('https://spa.example.com/logo.svg')
        ->setHomepageUrl('https://spa.example.com/app');

    $consent = ConsentClient::fromClient($client);

    expect($consent->identifier)->toBe('forum-spa')
        ->and($consent->name)->toBe('Forum SPA')
        ->and($consent->logoUrl)->toBe('https://spa.example.com/logo.svg')
        ->and($consent->homepageUrl)->toBe('https://spa.example.com/app')
        ->and($consent->domain)->toBe('spa.example.com');
});

it('shows just the name of an application without logo or web site', function () {
    $consent = ConsentClient::fromClient(new Client('Forum SPA', 'forum-spa', null));

    expect($consent->name)->toBe('Forum SPA')
        ->and($consent->logoUrl)->toBeNull()
        ->and($consent->homepageUrl)->toBeNull()
        ->and($consent->domain)->toBeNull();
});

it('shows just the name of a client that is not one of ours', function () {
    $client = Mockery::mock(ClientInterface::class);
    $client->shouldReceive('getIdentifier')->andReturn('other');
    $client->shouldReceive('getName')->andReturn('Other');

    $consent = ConsentClient::fromClient($client);

    expect($consent->name)->toBe('Other')->and($consent->logoUrl)->toBeNull()->and($consent->domain)->toBeNull();
});

it('leaves out the domain port', function () {
    $consent = ConsentClient::fromClient(
        (new Client('Forum SPA', 'forum-spa', null))->setHomepageUrl('http://localhost:5173'),
    );

    expect($consent->domain)->toBe('localhost');
});

it('ignores addresses that are not http or https, even if stored', function (string $address) {
    $consent = ConsentClient::fromClient(
        (new Client('Forum SPA', 'forum-spa', null))->setLogoUrl($address)->setHomepageUrl($address),
    );

    expect($consent->logoUrl)->toBeNull()->and($consent->homepageUrl)->toBeNull()->and($consent->domain)->toBeNull();
})->with(['javascript:alert(1)', 'data:image/png;base64,AAAA', '//spa.example.com/logo.svg', 'not a url']);

it('knows what a web address is', function () {
    expect(ClientRules::isWebAddress('https://example.com/a'))->toBeTrue()
        ->and(ClientRules::isWebAddress('ftp://example.com'))->toBeFalse()
        ->and(ClientRules::isWebAddress('https://'))->toBeFalse();
});
