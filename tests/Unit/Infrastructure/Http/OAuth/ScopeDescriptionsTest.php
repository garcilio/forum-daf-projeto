<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Http\OAuth;

use App\Infrastructure\Http\OAuth\ScopeDescriptions;

arch('it is immutable')
    ->expect(ScopeDescriptions::class)
    ->toBeFinal()
    ->toBeReadonly();

it('describes the scopes in plain words', function () {
    $described = (new ScopeDescriptions())->describe(['profile', 'forum:write']);

    expect($described)->toBe([
        ['id' => 'profile', 'label' => 'Your profile', 'description' => 'Read your name.', 'icon' => 'profile'],
        ['id' => 'forum:write', 'label' => 'Post to the forum', 'description' => 'Ask questions, answer and vote on your behalf.', 'icon' => 'write'],
    ]);
});

it('still lists a scope it does not know, with a neutral description', function () {
    $described = (new ScopeDescriptions())->describe(['custom']);

    expect($described[0]['id'])->toBe('custom')
        ->and($described[0]['label'])->toBe('custom')
        ->and($described[0]['description'])->toBe('Access that is not described.')
        ->and($described[0]['icon'])->toBe('read');
});

it('describes nothing when no scope is requested', function () {
    expect((new ScopeDescriptions())->describe([]))->toBe([]);
});
