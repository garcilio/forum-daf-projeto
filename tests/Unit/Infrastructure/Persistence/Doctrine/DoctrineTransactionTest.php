<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Persistence\Doctrine;

use App\Application\Exception\UniqueConstraintViolation;
use App\Application\Transaction;
use App\Infrastructure\Persistence\Doctrine\DoctrineTransaction;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Mockery;
use RuntimeException;

arch('it is immutable')
    ->expect(DoctrineTransaction::class)
    ->toBeFinal()
    ->toBeReadonly();

beforeEach(function () {
    $this->entityManager = Mockery::mock(EntityManagerInterface::class);

    $this->transaction = new DoctrineTransaction($this->entityManager);
});

afterEach(fn () => Mockery::close());

it('implements the Transaction port', function () {
    expect($this->transaction)->toBeInstanceOf(Transaction::class);
});

it('runs the operation inside a Doctrine transaction and returns its result', function () {
    $operation = fn () => 'result';
    $this->entityManager->shouldReceive('wrapInTransaction')->once()->with($operation)->andReturn('result');

    expect($this->transaction->run($operation))->toBe('result');
});

it('translates a unique constraint violation', function () {
    $violation = Mockery::mock(UniqueConstraintViolationException::class);
    $violation->shouldReceive('getMessage')->andReturn('duplicate key');
    $this->entityManager->shouldReceive('wrapInTransaction')->once()->andThrow($violation);

    try {
        $this->transaction->run(fn () => null);
        $this->fail('Expected UniqueConstraintViolation');
    } catch (UniqueConstraintViolation $error) {
        expect($error->getPrevious())->toBe($violation);
    }
});

it('does not hide other failures', function () {
    $failure = new RuntimeException('database down');
    $this->entityManager->shouldReceive('wrapInTransaction')->once()->andThrow($failure);

    expect(fn () => $this->transaction->run(fn () => null))->toThrow($failure);
});
