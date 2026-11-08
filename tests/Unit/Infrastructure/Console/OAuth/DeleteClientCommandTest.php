<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Console\OAuth;

use App\Infrastructure\Console\OAuth\DeleteClientCommand;
use App\Infrastructure\Http\OAuth\Client\Client;
use League\Bundle\OAuth2ServerBundle\Manager\ClientManagerInterface;
use Mockery;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

arch('it is immutable')
    ->expect(DeleteClientCommand::class)
    ->toBeFinal()
    ->toBeReadonly();

beforeEach(function () {
    $this->clients = Mockery::mock(ClientManagerInterface::class);

    $application = new Application();
    $application->addCommand(new DeleteClientCommand($this->clients));
    $this->tester = new CommandTester($application->find('app:oauth:client:delete'));

    $this->client = new Client('Forum SPA', 'forum-spa', null);
    $this->clients->shouldReceive('find')->with('forum-spa')->andReturn($this->client);
    $this->clients->shouldReceive('find')->with('missing')->andReturnNull();
});

afterEach(fn () => Mockery::close());

it('removes the application when asked to and confirmed', function () {
    $this->clients->shouldReceive('remove')->once()->with($this->client);

    $result = $this->tester->run(['identifier' => 'forum-spa'], interactiveInputs: ['yes'], interactive: true);

    expect($result->statusCode)->toBe(0)->and($result->getDisplay())->toContain('OAuth application removed.');
});

it('removes nothing when the answer is no', function () {
    $this->clients->shouldNotReceive('remove');

    $result = $this->tester->run(['identifier' => 'forum-spa'], interactiveInputs: ['no'], interactive: true);

    expect($result->statusCode)->toBe(1)->and($result->getDisplay())->toContain('Nothing was removed');
});

it('removes nothing when it cannot ask', function () {
    $this->clients->shouldNotReceive('remove');

    $result = $this->tester->run(['identifier' => 'forum-spa'], interactive: false);

    expect($result->statusCode)->toBe(1)->and($result->getDisplay())->toContain('--force');
});

it('removes the application without asking when forced', function () {
    $this->clients->shouldReceive('remove')->once()->with($this->client);

    $result = $this->tester->run(['identifier' => 'forum-spa', '--force' => true], interactive: false);

    expect($result->statusCode)->toBe(0);
});

it('says when the application does not exist', function () {
    $this->clients->shouldNotReceive('remove');

    $result = $this->tester->run(['identifier' => 'missing', '--force' => true]);

    expect($result->statusCode)->toBe(1)->and($result->getDisplay())->toContain('does not exist');
});
