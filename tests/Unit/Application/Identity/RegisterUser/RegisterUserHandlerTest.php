<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Application\Identity\RegisterUser;

use App\Application\DomainEventDispatcher;
use App\Application\Exception\UniqueConstraintViolation;
use App\Application\Identity\RegisterUser\RegisterUserCommand;
use App\Application\Identity\RegisterUser\RegisterUserHandler;
use App\Application\Identity\UserView;
use App\Application\Transaction;
use App\Domain\Identity\Event\UserRegistered;
use App\Domain\Identity\Exception\EmailAlreadyRegistered;
use App\Domain\Identity\Exception\InvalidUserName;
use App\Domain\Identity\User;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\HashedPassword;
use App\Domain\Identity\User\PasswordHasher;
use App\Domain\Identity\User\PlainPassword;
use App\Domain\Identity\User\UserId;
use App\Domain\Identity\UserRepository;
use Mockery;

arch('the command is immutable')
    ->expect(RegisterUserCommand::class)
    ->toBeFinal()
    ->toBeReadonly();

beforeEach(function () {
    $this->userRepository = Mockery::mock(UserRepository::class);
    $this->transaction = Mockery::mock(Transaction::class);
    $this->passwordHasher = Mockery::mock(PasswordHasher::class);
    $this->dispatcher = Mockery::mock(DomainEventDispatcher::class);

    $this->handler = new RegisterUserHandler(
        $this->userRepository,
        $this->transaction,
        $this->passwordHasher,
        $this->dispatcher,
    );

    $this->command = new RegisterUserCommand(
        'John Doe',
        Email::fromString('john.doe@example.com'),
        PlainPassword::fromString('a-long-enough-secret'),
    );
    $this->hashed = HashedPassword::fromHash('$hashed');
});

afterEach(fn () => Mockery::close());

it('registers a new user and returns its view', function () {
    $this->userRepository->shouldReceive('findByEmail')->once()->with($this->command->email)->andReturnNull();
    $this->passwordHasher->shouldReceive('hash')->once()->with($this->command->password)->andReturn($this->hashed);
    $this->transaction->shouldReceive('run')->once()->andReturnUsing(fn (callable $operation) => $operation());
    $this->userRepository->shouldReceive('add')->once()->with(Mockery::on(
        fn (User $user) => $user->name() === 'John Doe'
            && $user->email()->equalsTo($this->command->email)
            && $user->password() === $this->hashed,
    ))->andReturnUsing(fn (User $user) => $user);
    $this->dispatcher->shouldReceive('dispatch')->once();

    $view = ($this->handler)($this->command);

    expect($view)->toBeInstanceOf(UserView::class)
        ->and($view->name)->toBe('John Doe')
        ->and($view->email->equalsTo($this->command->email))->toBeTrue()
        ->and($view->id)->toBeInstanceOf(UserId::class);
});

it('dispatches the events recorded by the user once it is persisted', function () {
    $this->userRepository->shouldReceive('findByEmail')->andReturnNull();
    $this->passwordHasher->shouldReceive('hash')->andReturn($this->hashed);

    $persisted = false;
    $this->transaction->shouldReceive('run')->once()->andReturnUsing(function (callable $operation) use (&$persisted) {
        $operation();
        $persisted = true;
    });
    $this->userRepository->shouldReceive('add')->andReturnUsing(fn (User $user) => $user);
    $this->dispatcher->shouldReceive('dispatch')->once()->andReturnUsing(function (...$events) use (&$persisted) {
        expect($persisted)->toBeTrue()
            ->and($events)->toHaveCount(1)
            ->and($events[0])->toBeInstanceOf(UserRegistered::class);
    });

    ($this->handler)($this->command);
});

it('refuses an email that is already registered', function () {
    $this->userRepository->shouldReceive('findByEmail')->once()->andReturn(Mockery::mock(User::class));
    $this->passwordHasher->shouldNotReceive('hash');
    $this->transaction->shouldNotReceive('run');
    $this->dispatcher->shouldNotReceive('dispatch');

    expect(fn () => ($this->handler)($this->command))->toThrow(EmailAlreadyRegistered::class);
});

it('translates a unique violation found while persisting into an already registered email', function () {
    $violation = new UniqueConstraintViolation('duplicate key');
    $this->userRepository->shouldReceive('findByEmail')->andReturnNull();
    $this->passwordHasher->shouldReceive('hash')->andReturn($this->hashed);
    $this->transaction->shouldReceive('run')->once()->andThrow($violation);
    $this->dispatcher->shouldNotReceive('dispatch');

    try {
        ($this->handler)($this->command);
        $this->fail('Expected EmailAlreadyRegistered');
    } catch (EmailAlreadyRegistered $error) {
        expect($error->meta())->toBe(['address' => 'john.doe@example.com'])
            ->and($error->getPrevious())->toBe($violation);
    }
});

it('does not persist or dispatch anything when the user is not valid', function () {
    $command = new RegisterUserCommand(
        '   ',
        Email::fromString('john.doe@example.com'),
        PlainPassword::fromString('a-long-enough-secret'),
    );
    $this->userRepository->shouldReceive('findByEmail')->andReturnNull();
    $this->passwordHasher->shouldReceive('hash')->andReturn($this->hashed);
    $this->transaction->shouldNotReceive('run');
    $this->dispatcher->shouldNotReceive('dispatch');

    expect(fn () => ($this->handler)($command))->toThrow(InvalidUserName::class);
});

it('does not dispatch events when persisting fails', function () {
    $failure = new \RuntimeException('database down');
    $this->userRepository->shouldReceive('findByEmail')->andReturnNull();
    $this->passwordHasher->shouldReceive('hash')->andReturn($this->hashed);
    $this->transaction->shouldReceive('run')->once()->andThrow($failure);
    $this->dispatcher->shouldNotReceive('dispatch');

    expect(fn () => ($this->handler)($this->command))->toThrow($failure);
});
