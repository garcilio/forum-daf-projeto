<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\Console\OAuth;

use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

uses(KernelTestCase::class);

it('registers the client commands with their dependencies wired', function (string $name, array $options) {
    static::bootKernel();

    $command = (new Application(static::$kernel))->find($name);

    expect(array_keys($command->getDefinition()->getOptions()))->toContain(...$options);
})->with([
    ['app:oauth:client:create', ['redirect-uri', 'grant-type', 'scope', 'public', 'logo-url', 'homepage-url']],
    ['app:oauth:client:update', ['name', 'logo-url', 'remove-logo', 'homepage-url', 'add-scope', 'activate']],
    ['app:oauth:client:delete', ['force']],
]);

it('uses the application client as the bundle client', function () {
    static::bootKernel();

    $clients = static::getContainer()->get(\League\Bundle\OAuth2ServerBundle\Manager\ClientManagerInterface::class);
    $application = (new \App\Infrastructure\Http\OAuth\Client\Client('Forum SPA', 'forum-spa', null))
        ->setHomepageUrl('https://spa.example.com');
    $clients->save($application);

    expect($clients->find('forum-spa'))->toBeInstanceOf(\App\Infrastructure\Http\OAuth\Client\Client::class);
});
