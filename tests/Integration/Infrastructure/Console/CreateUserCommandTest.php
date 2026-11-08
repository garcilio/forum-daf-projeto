<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\Console;

use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

uses(KernelTestCase::class);

it('is registered in the application with its dependencies wired', function () {
    static::bootKernel();

    // Finding the command instantiates it, which builds the handler and all its real dependencies.
    $command = (new Application(static::$kernel))->find('app:user:create');

    expect($command->getDescription())->toBe('Registers a new user')
        ->and(array_keys($command->getDefinition()->getArguments()))->toBe(['name', 'email', 'password']);
});
