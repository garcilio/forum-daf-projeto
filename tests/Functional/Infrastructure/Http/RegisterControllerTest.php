<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Functional\Infrastructure\Http;

use App\Application\Identity\RegisterUser\RegisterUserCommand;
use App\Application\Identity\RegisterUser\RegisterUserHandler;
use App\Application\Identity\UserView;
use App\Domain\Identity\Exception\EmailAlreadyRegistered;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\UserId;
use Mockery;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\BrowserKit\AbstractBrowser;
use Symfony\Component\DomCrawler\Crawler;

uses(WebTestCase::class);

afterEach(fn () => Mockery::close());

/**
 * Opens the registration page and returns the crawler of the page.
 */
function registrationPage(AbstractBrowser $client): Crawler
{
    return $client->request('GET', '/register');
}

/**
 * Fills in and submits the registration form.
 *
 * @param array<string, string> $values The values of the fields to fill in, by field name.
 */
function submitRegistration(AbstractBrowser $client, array $values, bool $agree = true): void
{
    $form = registrationPage($client)->selectButton('Create account')->form();

    foreach ($values as $field => $value) {
        $form["registration_form[$field]"] = $value;
    }
    if ($agree) {
        $form['registration_form[agreeTerms]']->tick();
    }

    $client->submit($form);
}

const VALID_REGISTRATION = [
    'name' => 'John Doe',
    'email' => 'john.doe@example.com',
    'plainPassword' => 'a-long-enough-secret',
];

it('shows the registration form', function () {
    $client = static::createClient();

    $crawler = registrationPage($client);

    expect($client->getResponse()->getStatusCode())->toBe(200)
        ->and($crawler->filter('input[name="registration_form[name]"]'))->toHaveCount(1)
        ->and($crawler->filter('input[name="registration_form[email]"]'))->toHaveCount(1)
        ->and($crawler->filter('input[name="registration_form[plainPassword]"][type="password"]'))->toHaveCount(1)
        ->and($crawler->filter('input[name="registration_form[agreeTerms]"]'))->toHaveCount(1);
});

it('registers the user and goes back to the home page', function () {
    $client = static::createClient();
    // Keep the container (and the test double set in it) across the requests of the test.
    $client->disableReboot();
    $handler = Mockery::mock(RegisterUserHandler::class);
    $handler->shouldReceive('__invoke')->once()->with(Mockery::on(
        fn (RegisterUserCommand $command) => $command->name === 'John Doe'
            && $command->email->value() === 'john.doe@example.com'
            && $command->password->reveal() === 'a-long-enough-secret',
    ))->andReturn(new UserView(UserId::generate(), 'John Doe', Email::fromString('john.doe@example.com')));
    static::getContainer()->set(RegisterUserHandler::class, $handler);

    submitRegistration($client, VALID_REGISTRATION);

    expect($client->getResponse()->isRedirect('/'))->toBeTrue();

    $client->followRedirect();

    expect($client->getResponse()->getContent())->toContain('Your account was created.');
});

it('shows the errors of an invalid form without calling the use case', function (array $values, string $message, bool $agree) {
    $client = static::createClient();
    // Keep the container (and the test double set in it) across the requests of the test.
    $client->disableReboot();
    $handler = Mockery::mock(RegisterUserHandler::class);
    $handler->shouldNotReceive('__invoke');
    static::getContainer()->set(RegisterUserHandler::class, $handler);

    submitRegistration($client, $values, $agree);

    expect($client->getResponse()->getStatusCode())->toBe(422)
        ->and($client->getResponse()->getContent())->toContain($message);
})->with([
    'blank name' => [['name' => ''] + VALID_REGISTRATION, 'Please enter your name.', true],
    'invalid email' => [['email' => 'not-an-email'] + VALID_REGISTRATION, 'Please enter a valid email address.', true],
    'short password' => [['plainPassword' => 'short'] + VALID_REGISTRATION, 'must be at least 8 characters', true],
    'terms not accepted' => [VALID_REGISTRATION, 'You must agree to the terms of use.', false],
]);

it('shows the errors raised by the use case next to the field', function () {
    $client = static::createClient();
    // Keep the container (and the test double set in it) across the requests of the test.
    $client->disableReboot();
    $handler = Mockery::mock(RegisterUserHandler::class);
    $handler->shouldReceive('__invoke')->once()->andThrow(EmailAlreadyRegistered::forAddress('john.doe@example.com'));
    static::getContainer()->set(RegisterUserHandler::class, $handler);

    submitRegistration($client, VALID_REGISTRATION);

    expect($client->getResponse()->getStatusCode())->toBe(422)
        ->and($client->getResponse()->getContent())->toContain('The email &quot;john.doe@example.com&quot; is already registered.');
});
