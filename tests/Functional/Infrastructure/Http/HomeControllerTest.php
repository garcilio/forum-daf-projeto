<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Functional\Infrastructure\Http;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

uses(WebTestCase::class);

it('shows the home page', function () {
    $client = static::createClient();

    $client->request('GET', '/');

    expect($client->getResponse()->getStatusCode())->toBe(200)
        ->and($client->getResponse()->getContent())->toContain('Ask the community');
});

it('only answers GET requests on the home page', function () {
    $client = static::createClient();

    $client->request('POST', '/');

    expect($client->getResponse()->getStatusCode())->toBe(405);
});
