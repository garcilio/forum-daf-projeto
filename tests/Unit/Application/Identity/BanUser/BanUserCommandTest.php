<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Application\Identity\BanUser;

use App\Application\Identity\BanUser\BanUserCommand;
use App\Domain\Identity\User\UserId;

arch('the command is immutable')
    ->expect(BanUserCommand::class)
    ->toBeFinal()
    ->toBeReadonly();

it('holds the user to ban and the reason', function () {
    $userId = UserId::generate();

    $command = new BanUserCommand($userId, 'Spam');

    expect($command->userId)->toBe($userId)
        ->and($command->reason)->toBe('Spam');
});
