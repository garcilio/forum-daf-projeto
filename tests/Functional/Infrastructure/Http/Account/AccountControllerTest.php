<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Functional\Infrastructure\Http\Account;

use App\Application\DomainEventDispatcher;
use App\Application\Exception\UniqueConstraintViolation;
use App\Application\Identity\ChangePassword\ChangePasswordHandler;
use App\Application\Transaction;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\HashedPassword;
use App\Domain\Identity\User\PasswordHasher;
use App\Domain\Identity\User\PlainPassword;
use Mockery;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

use function App\Tests\Functional\Infrastructure\Http\Admin\editBrowser;

require_once __DIR__ . '/../Admin/EditUserHelpers.php';

uses(WebTestCase::class);

afterEach(fn () => Mockery::close());

/**
 * Signs in as a user without roles other than ROLE_USER, who is also the one that is stored.
 * Makes the password work with a hasher that accepts only "current-password".
 */
function accountBrowser($browser, ?UniqueConstraintViolation $violation = null): Mockery\MockInterface
{
    [$id, $me, $users] = editBrowser($browser, ['ROLE_USER'], $violation, editMyself: true);

    $hasher = Mockery::mock(PasswordHasher::class);
    $hasher->shouldReceive('verify')->andReturnUsing(
        fn (HashedPassword $hashed, PlainPassword $plain) => $plain->reveal() === 'current-password',
    );
    $hasher->shouldReceive('hash')->andReturn(HashedPassword::fromHash('new-hash'));

    $transaction = Mockery::mock(Transaction::class);
    $transaction->shouldReceive('run')->andReturnUsing(fn (callable $operation) => $operation());
    $dispatcher = Mockery::mock(DomainEventDispatcher::class);
    $dispatcher->shouldReceive('dispatchEventsFrom');

    $browser->getContainer()->set(
        ChangePasswordHandler::class,
        new ChangePasswordHandler($users, $hasher, $transaction, $dispatcher),
    );

    return $me;
}

it('shows the signed in user their details and the password form', function () {
    $browser = static::createClient();
    accountBrowser($browser);

    $crawler = $browser->request('GET', '/account');

    expect($browser->getResponse()->getStatusCode())->toBe(200)
        ->and($crawler->filter('h1')->text())->toBe('My account')
        ->and($crawler->filter('input[name="user_details_form[name]"]')->attr('value'))->toBe('Me')
        ->and($crawler->filter('input[name="user_details_form[email]"]')->attr('value'))->toBe('me@example.com')
        ->and($crawler->filter('form#details')->attr('action'))->toBe('/account/details')
        ->and($crawler->filter('form#password')->attr('action'))->toBe('/account/password');
});

it('offers the account in the menu of the user', function () {
    $browser = static::createClient();
    accountBrowser($browser);

    $crawler = $browser->request('GET', '/');

    $items = $crawler->filter('.user-menu__panel a')->each(fn ($link) => trim($link->text()));
    expect($crawler->filter('.user-menu__panel a[href="/account"]')->count())->toBe(1)
        ->and($items)->toBe(['My account', 'My activity', 'Sign out']);
});

it('offers the administration in the menu of an admin', function () {
    $browser = static::createClient();
    editBrowser($browser, ['ROLE_ADMIN']);

    $crawler = $browser->request('GET', '/');

    $items = $crawler->filter('.user-menu__panel a')->each(fn ($link) => trim($link->text()));
    expect($items)->toBe(['My account', 'My activity', 'Admin', 'Sign out']);
});

it('sends who is not signed in to the login', function (string $method, string $path) {
    $browser = static::createClient();

    $browser->request($method, $path);

    expect($browser->getResponse()->isRedirect())->toBeTrue()
        ->and($browser->getResponse()->headers->get('Location'))->toContain('/login');
})->with([
    'the page' => ['GET', '/account'],
    'the details' => ['POST', '/account/details'],
    'the password' => ['POST', '/account/password'],
]);

it('updates the details of the signed in user', function () {
    $browser = static::createClient();
    $me = accountBrowser($browser);
    $me->shouldReceive('updateDetails')->once()
        ->with('Alice Smith', Mockery::on(fn (Email $email) => $email->value() === 'alice.smith@example.com'))
        ->andReturnSelf();

    $crawler = $browser->request('GET', '/account');
    $browser->submit($crawler->selectButton('Save details')->form([
        'user_details_form[name]' => 'Alice Smith',
        'user_details_form[email]' => 'alice.smith@example.com',
    ]));

    expect($browser->getResponse()->isRedirect('/account'))->toBeTrue()
        ->and($browser->followRedirect()->filter('.flashes')->text())->toContain('Your details were updated.');
});

it('shows the error of details that are not valid and updates nothing', function () {
    $browser = static::createClient();
    $me = accountBrowser($browser);
    $me->shouldNotReceive('updateDetails');

    $crawler = $browser->request('GET', '/account');
    $crawler = $browser->submit($crawler->selectButton('Save details')->form([
        'user_details_form[name]' => '',
        'user_details_form[email]' => 'not-an-email',
    ]));

    expect($browser->getResponse()->getStatusCode())->toBe(422)
        ->and($crawler->filter('form#details .field__errors')->text())->toContain('Please enter the name.')
        ->and($crawler->filter('form#password')->count())->toBe(1);
});

it('shows the error of an email that another user has', function () {
    $browser = static::createClient();
    accountBrowser($browser, new UniqueConstraintViolation());

    $crawler = $browser->request('GET', '/account');
    $crawler = $browser->submit($crawler->selectButton('Save details')->form([
        'user_details_form[name]' => 'Me',
        'user_details_form[email]' => 'bob@example.com',
    ]));

    expect($browser->getResponse()->getStatusCode())->toBe(422)
        ->and($crawler->filter('form#details .field__errors')->text())->toContain('bob@example.com');
});

it('keeps the user signed in after the email changes', function () {
    $browser = static::createClient();
    $me = accountBrowser($browser);
    $me->shouldReceive('updateDetails')->once()->andReturnSelf();

    $crawler = $browser->request('GET', '/account');
    $browser->submit($crawler->selectButton('Save details')->form([
        'user_details_form[name]' => 'Me',
        'user_details_form[email]' => 'new@example.com',
    ]));
    $browser->followRedirect();

    expect($browser->getResponse()->getStatusCode())->toBe(200);
});

it('changes the password of the signed in user', function () {
    $browser = static::createClient();
    $me = accountBrowser($browser);
    $me->shouldReceive('changePassword')->once()
        ->with(Mockery::on(fn (HashedPassword $password) => $password->value() === 'new-hash'))
        ->andReturnSelf();

    $crawler = $browser->request('GET', '/account');
    $browser->submit($crawler->selectButton('Change password')->form([
        'change_password_form[currentPassword]' => 'current-password',
        'change_password_form[newPassword][first]' => 'a-new-password',
        'change_password_form[newPassword][second]' => 'a-new-password',
    ]));

    expect($browser->getResponse()->isRedirect('/account'))->toBeTrue()
        ->and($browser->followRedirect()->filter('.flashes')->text())->toContain('Your password was changed.');
});

it('does not change the password when the current one is wrong', function () {
    $browser = static::createClient();
    $me = accountBrowser($browser);
    $me->shouldNotReceive('changePassword');

    $crawler = $browser->request('GET', '/account');
    $crawler = $browser->submit($crawler->selectButton('Change password')->form([
        'change_password_form[currentPassword]' => 'wrong-password',
        'change_password_form[newPassword][first]' => 'a-new-password',
        'change_password_form[newPassword][second]' => 'a-new-password',
    ]));

    expect($browser->getResponse()->getStatusCode())->toBe(422)
        ->and($crawler->filter('form#password .field__errors')->text())->toContain('The current password is not correct.');
});

it('does not change the password when the new ones do not match or are too short', function (string $first, string $second, string $error) {
    $browser = static::createClient();
    $me = accountBrowser($browser);
    $me->shouldNotReceive('changePassword');

    $crawler = $browser->request('GET', '/account');
    $crawler = $browser->submit($crawler->selectButton('Change password')->form([
        'change_password_form[currentPassword]' => 'current-password',
        'change_password_form[newPassword][first]' => $first,
        'change_password_form[newPassword][second]' => $second,
    ]));

    expect($browser->getResponse()->getStatusCode())->toBe(422)
        ->and($crawler->filter('form#password')->text())->toContain($error);
})->with([
    'different' => ['a-new-password', 'another-password', 'The two passwords do not match.'],
    'short' => ['short', 'short', 'at least 8 characters'],
]);
