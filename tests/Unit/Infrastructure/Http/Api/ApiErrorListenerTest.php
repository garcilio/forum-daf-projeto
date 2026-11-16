<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Http\Api;

use App\Application\Exception\SortNotAllowed;
use App\Domain\Identity\Exception\UserNotFound;
use App\Infrastructure\Http\Api\ApiErrorListener;
use Mockery;
use RuntimeException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\User\InMemoryUser;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Exception\ValidationFailedException;
use Throwable;

arch('it is immutable')
    ->expect(ApiErrorListener::class)
    ->toBeFinal()
    ->toBeReadonly();

beforeEach(function () {
    $this->tokens = Mockery::mock(TokenStorageInterface::class);
    $this->listener = new ApiErrorListener($this->tokens);
    $this->kernel = Mockery::mock(HttpKernelInterface::class);

    $this->failure = function (Throwable $error, string $path = '/api/me'): ?Response {
        $event = new ExceptionEvent($this->kernel, Request::create($path), HttpKernelInterface::MAIN_REQUEST, $error);
        $this->listener->onException($event);

        return $event->getResponse();
    };
    $this->document = fn (Response $response): array => json_decode((string) $response->getContent(), true);
});

afterEach(fn () => Mockery::close());

it('answers a missing resource as a JSON:API error', function () {
    $response = ($this->failure)(new NotFoundHttpException());

    expect($response->getStatusCode())->toBe(404)
        ->and($response->headers->get('Content-Type'))->toBe('application/vnd.api+json')
        ->and(($this->document)($response))->toBe([
            'jsonapi' => ['version' => '1.1'],
            'errors' => [[
                'status' => '404',
                'title' => 'Not Found',
                'detail' => 'There is nothing at this address.',
            ]],
        ]);
});

it('answers an application error with its code and meta', function () {
    $response = ($this->failure)(UserNotFound::withIdentifier('abc'));

    expect($response->getStatusCode())->toBe(404)
        ->and(($this->document)($response)['errors'][0])->toBe([
            'status' => '404',
            'title' => 'Not Found',
            'code' => 'user_not_found',
            'detail' => 'There is no user with the identifier "abc".',
            'meta' => ['userId' => 'abc'],
        ]);
});

it('answers a request without a signed in caller as unauthorized', function () {
    $this->tokens->shouldReceive('getToken')->andReturnNull();

    $response = ($this->failure)(new AccessDeniedException());

    expect($response->getStatusCode())->toBe(401)
        ->and($response->headers->get('WWW-Authenticate'))->toBe('Bearer')
        ->and(($this->document)($response)['errors'][0]['title'])->toBe('Unauthorized');
});

it('answers an authentication failure as unauthorized', function () {
    $response = ($this->failure)(new AuthenticationException());

    expect($response->getStatusCode())->toBe(401)
        ->and($response->headers->get('WWW-Authenticate'))->toBe('Bearer');
});

it('answers a caller that is not allowed as forbidden', function () {
    $token = Mockery::mock(TokenInterface::class);
    $token->shouldReceive('getUser')->andReturn(new InMemoryUser('john', null));
    $this->tokens->shouldReceive('getToken')->andReturn($token);

    $response = ($this->failure)(new AccessDeniedException());

    expect($response->getStatusCode())->toBe(403)
        ->and($response->headers->get('WWW-Authenticate'))->toBeNull()
        ->and(($this->document)($response)['errors'][0]['title'])->toBe('Forbidden');
});

it('leaves the errors of other paths alone', function () {
    expect(($this->failure)(new NotFoundHttpException(), '/login'))->toBeNull()
        ->and(($this->failure)(new NotFoundHttpException(), '/apiary'))->toBeNull();
});

it('does not explain an unexpected failure', function () {
    expect(($this->failure)(new RuntimeException('database password')))->toBeNull();
});

it('renders the bare 401 of a rejected token as an error document', function () {
    $event = new ResponseEvent(
        $this->kernel,
        Request::create('/api/me'),
        HttpKernelInterface::MAIN_REQUEST,
        new Response('The resource server rejected the request.', 401),
    );

    $this->listener->onResponse($event);

    expect($event->getResponse()->getStatusCode())->toBe(401)
        ->and($event->getResponse()->headers->get('Content-Type'))->toBe('application/vnd.api+json')
        ->and($event->getResponse()->headers->get('WWW-Authenticate'))->toBe('Bearer')
        ->and($event->getResponse()->getContent())->not->toContain('resource server');
});

it('leaves the other responses alone', function (Request $request, Response $response) {
    $event = new ResponseEvent($this->kernel, $request, HttpKernelInterface::MAIN_REQUEST, $response);

    $this->listener->onResponse($event);

    expect($event->getResponse())->toBe($response);
})->with([
    'a success' => [fn () => Request::create('/api/me'), fn () => new Response('ok', 200)],
    'a 401 elsewhere' => [fn () => Request::create('/login'), fn () => new Response('no', 401)],
]);

it('answers the query parameters that are not valid, an error for each one, saying which', function () {
    $violations = new ConstraintViolationList([
        new ConstraintViolation('This value should be of type bool.', null, [], null, 'filter.admin', 'maybe'),
        new ConstraintViolation('This value should be between 1 and 100.', null, [], null, 'page.size', 500),
        new ConstraintViolation('This value is not valid.', null, [], null, 'filter', 'x'),
    ]);
    $error = new BadRequestHttpException('invalid', new ValidationFailedException(null, $violations));

    $response = ($this->failure)($error, '/api/users');

    expect($response->getStatusCode())->toBe(400)
        ->and($response->headers->get('Content-Type'))->toBe('application/vnd.api+json')
        ->and(($this->document)($response))->toBe([
            'jsonapi' => ['version' => '1.1'],
            'errors' => [
                [
                    'status' => '400',
                    'title' => 'Bad Request',
                    'detail' => 'This value should be of type bool.',
                    'source' => ['parameter' => 'filter[admin]'],
                ],
                [
                    'status' => '400',
                    'title' => 'Bad Request',
                    'detail' => 'This value should be between 1 and 100.',
                    'source' => ['parameter' => 'page[size]'],
                ],
                [
                    'status' => '400',
                    'title' => 'Bad Request',
                    'detail' => 'This value is not valid.',
                    'source' => ['parameter' => 'filter'],
                ],
            ],
        ]);
});

it('does not say a parameter when the violation is not of one', function () {
    $violations = new ConstraintViolationList([
        new ConstraintViolation('The query string is not valid.', null, [], null, '', null),
    ]);
    $error = new BadRequestHttpException('invalid', new ValidationFailedException(null, $violations));

    $response = ($this->failure)($error, '/api/users');

    expect(($this->document)($response)['errors'])->toBe([[
        'status' => '400',
        'title' => 'Bad Request',
        'detail' => 'The query string is not valid.',
    ]]);
});

it('answers a bad request that is not about validation without details', function () {
    $response = ($this->failure)(new BadRequestHttpException('boom'), '/api/users');

    expect($response->getStatusCode())->toBe(400)
        ->and(($this->document)($response)['errors'])->toBe([['status' => '400', 'title' => 'Bad Request']]);
});

it('answers an application error about a query parameter with the parameter as its source', function () {
    $response = ($this->failure)(SortNotAllowed::by('email'), '/api/users');

    expect($response->getStatusCode())->toBe(400)
        ->and($response->headers->get('Content-Type'))->toBe('application/vnd.api+json')
        ->and(($this->document)($response)['errors'])->toBe([[
            'status' => '400',
            'title' => 'Bad Request',
            'code' => 'sort_not_allowed',
            'detail' => 'The list cannot be sorted by "email" for this caller.',
            'source' => ['parameter' => 'sort'],
            'meta' => ['field' => 'email'],
        ]]);
});

it('keeps answering the source of the other application errors as a pointer', function () {
    $response = ($this->failure)(UserNotFound::withIdentifier('abc', '/data/id'));

    expect(($this->document)($response)['errors'][0]['source'])->toBe(['pointer' => '/data/id']);
});
