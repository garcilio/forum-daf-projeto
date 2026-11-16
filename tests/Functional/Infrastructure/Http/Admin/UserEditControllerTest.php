<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Functional\Infrastructure\Http\Admin;

use App\Application\Exception\UniqueConstraintViolation;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\UserId;
use Mockery;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

require_once __DIR__ . '/EditUserHelpers.php';

uses(WebTestCase::class);

afterEach(fn () => Mockery::close());

it('shows the form with the details of the user to an admin', function () {
    $browser = static::createClient();
    [$id] = editBrowser($browser, ['ROLE_ADMIN']);

    $crawler = $browser->request('GET', '/admin/users/' . $id->value() . '/edit');

    expect($browser->getResponse()->getStatusCode())->toBe(200)
        ->and($crawler->filter('h1')->text())->toBe('Alice')
        ->and($crawler->filter('input[name="user_details_form[name]"]')->attr('value'))->toBe('Alice')
        ->and($crawler->filter('input[name="user_details_form[email]"]')->attr('value'))->toBe('alice@example.com');
});

it('opens the form from the users list', function () {
    $browser = static::createClient();
    [$id] = editBrowser($browser, ['ROLE_ADMIN']);

    $crawler = $browser->request('GET', '/admin/users/' . $id->value() . '/edit');

    expect($crawler->filter('a[href="/admin/users"]')->count())->toBeGreaterThan(0);
});

it('updates the details of the user and goes back to the list', function () {
    $browser = static::createClient();
    [$id, $target] = editBrowser($browser, ['ROLE_ADMIN']);
    $target->shouldReceive('updateDetails')->once()
        ->with('Alice Smith', Mockery::on(fn (Email $email) => $email->value() === 'alice.smith@example.com'))
        ->andReturnSelf();

    $crawler = $browser->request('GET', '/admin/users/' . $id->value() . '/edit');
    $browser->submit($crawler->selectButton('Save changes')->form([
        'user_details_form[name]' => 'Alice Smith',
        'user_details_form[email]' => 'alice.smith@example.com',
    ]));

    expect($browser->getResponse()->isRedirect('/admin/users'))->toBeTrue();
});

it('shows the error of a name that is not valid and updates nothing', function () {
    $browser = static::createClient();
    [$id, $target] = editBrowser($browser, ['ROLE_ADMIN']);
    $target->shouldNotReceive('updateDetails');

    $crawler = $browser->request('GET', '/admin/users/' . $id->value() . '/edit');
    $crawler = $browser->submit($crawler->selectButton('Save changes')->form([
        'user_details_form[name]' => '',
        'user_details_form[email]' => 'alice@example.com',
    ]));

    expect($browser->getResponse()->getStatusCode())->toBe(422)
        ->and($crawler->filter('.field__errors')->text())->toContain('Please enter the name.');
});

it('shows the error of an email that is not valid and updates nothing', function () {
    $browser = static::createClient();
    [$id, $target] = editBrowser($browser, ['ROLE_ADMIN']);
    $target->shouldNotReceive('updateDetails');

    $crawler = $browser->request('GET', '/admin/users/' . $id->value() . '/edit');
    $crawler = $browser->submit($crawler->selectButton('Save changes')->form([
        'user_details_form[name]' => 'Alice',
        'user_details_form[email]' => 'not-an-email',
    ]));

    expect($browser->getResponse()->getStatusCode())->toBe(422)
        ->and($crawler->filter('.field__errors')->text())->toContain('valid email');
});

it('shows the error of an email that another user has', function () {
    $browser = static::createClient();
    [$id] = editBrowser($browser, ['ROLE_ADMIN'], new UniqueConstraintViolation());

    $crawler = $browser->request('GET', '/admin/users/' . $id->value() . '/edit');
    $crawler = $browser->submit($crawler->selectButton('Save changes')->form([
        'user_details_form[name]' => 'Alice',
        'user_details_form[email]' => 'bob@example.com',
    ]));

    expect($browser->getResponse()->getStatusCode())->toBe(422)
        ->and($crawler->filter('.field__errors')->text())->toContain('bob@example.com');
});

it('does not find a user that does not exist', function () {
    $browser = static::createClient();
    editBrowser($browser, ['ROLE_ADMIN']);

    $browser->request('GET', '/admin/users/' . UserId::generate()->value() . '/edit');
    expect($browser->getResponse()->getStatusCode())->toBe(404);

    $browser->request('GET', '/admin/users/not-a-user-id/edit');
    expect($browser->getResponse()->getStatusCode())->toBe(404);
});

it('forbids the users that are not admins', function () {
    $browser = static::createClient();
    [$id] = editBrowser($browser, ['ROLE_USER']);

    $browser->request('GET', '/admin/users/' . $id->value() . '/edit');

    expect($browser->getResponse()->getStatusCode())->toBe(403);
});

it('sends who is not signed in to the login', function () {
    $browser = static::createClient();

    $browser->request('GET', '/admin/users/' . UserId::generate()->value() . '/edit');

    expect($browser->getResponse()->isRedirect())->toBeTrue()
        ->and($browser->getResponse()->headers->get('Location'))->toContain('/login');
});
