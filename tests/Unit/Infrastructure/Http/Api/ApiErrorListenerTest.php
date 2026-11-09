<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Http\Api;

use App\Domain\Identity\Exception\UserNotFound;
use App\Infrastructure\Http\Api\ApiErrorListener;
use Mockery;
use RuntimeException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\User\InMemoryUser;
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
