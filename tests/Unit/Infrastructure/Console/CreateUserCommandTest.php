<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Console;

use App\Application\Identity\RegisterUser\RegisterUserCommand;
use App\Application\Identity\RegisterUser\RegisterUserHandler;
use App\Application\Identity\UserView;
use App\Domain\Identity\Exception\EmailAlreadyRegistered;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\UserId;
use App\Infrastructure\Console\CreateUserCommand;
use Mockery;
use RuntimeException;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

arch('it is immutable')
    ->expect(CreateUserCommand::class)
    ->toBeFinal()
    ->toBeReadonly();

beforeEach(function () {
    $this->handler = Mockery::mock(RegisterUserHandler::class);

    $application = new Application();
    $application->addCommand(new CreateUserCommand($this->handler));
    $this->tester = new CommandTester($application->find('app:user:create'));

    $this->view = new UserView(
        UserId::fromString('0192f0c0-0000-7000-8000-000000000000'),
        'John Doe',
        Email::fromString('john.doe@example.com'),
    );
});

afterEach(fn () => Mockery::close());

it('registers the user and shows it', function () {
    $this->handler->shouldReceive('__invoke')->once()->with(Mockery::on(
        fn (RegisterUserCommand $command) => $command->name === 'John Doe'
            && $command->email->value() === 'john.doe@example.com'
            && $command->password->reveal() === 'a-long-enough-secret',
    ))->andReturn($this->view);

    $result = $this->tester->run([
        'name' => 'John Doe',
        'email' => 'john.doe@example.com',
        'password' => 'a-long-enough-secret',
    ]);

    expect($result->statusCode)->toBe(0)
        ->and($result->getDisplay())->toContain('User registered.')
        ->toContain('0192f0c0-0000-7000-8000-000000000000')
        ->toContain('John Doe')
        ->toContain('john.doe@example.com');
});

it('asks for the password when it is not given', function () {
    $this->handler->shouldReceive('__invoke')->once()->with(Mockery::on(
        fn (RegisterUserCommand $command) => $command->password->reveal() === 'typed-secret-value',
    ))->andReturn($this->view);

    $result = $this->tester->run(
        ['name' => 'John Doe', 'email' => 'john.doe@example.com'],
        interactiveInputs: ['typed-secret-value'],
        interactive: true,
    );

    expect($result->statusCode)->toBe(0)
        ->and($result->getDisplay())->toContain('Password')
        ->not->toContain('typed-secret-value');
});

it('refuses invalid input without calling the use case', function (string $email, string $password, string $message) {
    $this->handler->shouldNotReceive('__invoke');

    $result = $this->tester->run(['name' => 'John Doe', 'email' => $email, 'password' => $password]);

    expect($result->statusCode)->toBe(1)
        ->and($result->getDisplay())->toContain($message);
})->with([
    'invalid email' => ['not-an-email', 'a-long-enough-secret', 'is not a valid email address'],
    'short password' => ['john.doe@example.com', 'short', 'at least'],
]);

it('reports the errors raised by the use case', function () {
    $this->handler->shouldReceive('__invoke')->once()->andThrow(EmailAlreadyRegistered::forAddress('john.doe@example.com'));

    $result = $this->tester->run([
        'name' => 'John Doe',
        'email' => 'john.doe@example.com',
        'password' => 'a-long-enough-secret',
    ]);

    expect($result->statusCode)->toBe(1)
        ->and($result->getDisplay())->toContain('The email "john.doe@example.com" is already registered.');
});

it('does not hide unexpected failures', function () {
    $failure = new RuntimeException('database down');
    $this->handler->shouldReceive('__invoke')->once()->andThrow($failure);

    expect(fn () => $this->tester->run([
        'name' => 'John Doe',
        'email' => 'john.doe@example.com',
        'password' => 'a-long-enough-secret',
    ]))->toThrow($failure);
});
