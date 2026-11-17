<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Identity\User;

use App\Domain\Identity\Exception\InvalidBanReason;
use App\Domain\Identity\User\Banishment;
use DateTimeImmutable;
use DateTimeZone;
use JsonSerializable;
use ReflectionClass;

arch('it is immutable')
    ->expect(Banishment::class)
    ->toBeFinal()
    ->toBeReadonly();

it('is created through its named constructor', function () {
    $constructor = (new ReflectionClass(Banishment::class))->getConstructor();

    expect($constructor?->isPrivate())->toBeTrue();
});

it('holds the reason and the date it occurred on', function () {
    $occurredOn = new DateTimeImmutable('2026-11-12T13:19:33+00:00');

    $banishment = Banishment::withReason('Spamming the forum', $occurredOn);

    expect($banishment->reason())->toBe('Spamming the forum')
        ->and($banishment->occurredOn())->toEqual($occurredOn);
});

it('occurs now when no date is given', function () {
    $before = new DateTimeImmutable();

    $banishment = Banishment::withReason('Spamming the forum');

    $after = new DateTimeImmutable();

    expect($banishment->occurredOn())->toBeInstanceOf(DateTimeImmutable::class)
        ->and($banishment->occurredOn())->toBeGreaterThanOrEqual($before)
        ->and($banishment->occurredOn())->toBeLessThanOrEqual($after);
});

it('keeps the reason as it was written', function (string $reason) {
    expect(Banishment::withReason($reason)->reason())->toBe($reason);
})->with([
    'plain' => 'Spamming the forum',
    'surrounding white space' => "  Spamming the forum\n",
    'non ascii' => 'Insultos repetidos: não respeitou os colegas',
    'upper case' => 'SPAM SPAM SPAM',
]);

it('keeps the time zone of the date it occurred on', function () {
    $occurredOn = new DateTimeImmutable('2026-07-01 10:00:00', new DateTimeZone('Europe/Lisbon'));

    $banishment = Banishment::withReason('Spamming the forum', $occurredOn);

    expect($banishment->occurredOn()->getTimezone()->getName())->toBe('Europe/Lisbon')
        ->and($banishment->occurredOn()->format('c'))->toBe('2026-07-01T10:00:00+01:00');
});

it('can be serialized to JSON', function () {
    expect(Banishment::withReason('Spamming the forum'))->toBeInstanceOf(JsonSerializable::class);
});

it('serializes the reason and the date as W3C', function () {
    $banishment = Banishment::withReason(
        'Spamming the forum',
        new DateTimeImmutable('2026-11-12T13:19:33+00:00'),
    );

    expect($banishment->jsonSerialize())->toBe([
        'reason' => 'Spamming the forum',
        'occurredOn' => '2026-11-12T13:19:33+00:00',
    ]);
});

it('serializes the date with the offset of its time zone', function () {
    $banishment = Banishment::withReason(
        'Spamming the forum',
        new DateTimeImmutable('2026-07-01 10:00:00', new DateTimeZone('Europe/Lisbon')),
    );

    expect($banishment->jsonSerialize()['occurredOn'])->toBe('2026-07-01T10:00:00+01:00');
});

it('serializes the date it occurred on when none was given', function () {
    $banishment = Banishment::withReason('Spamming the forum');

    expect($banishment->jsonSerialize()['occurredOn'])
        ->toBe($banishment->occurredOn()->format(DATE_W3C));
});

it('is encoded to JSON as an object with a reason and a date', function () {
    $banishment = Banishment::withReason(
        'Spamming the forum',
        new DateTimeImmutable('2026-11-12T13:19:33+00:00'),
    );

    expect(json_encode($banishment, JSON_THROW_ON_ERROR))
        ->toBe('{"reason":"Spamming the forum","occurredOn":"2026-11-12T13:19:33+00:00"}');
});

it('encodes a reason with non ascii characters without losing it', function () {
    $banishment = Banishment::withReason(
        'Não respeitou os colegas',
        new DateTimeImmutable('2026-11-12T13:19:33+00:00'),
    );

    $decoded = json_decode(json_encode($banishment, JSON_THROW_ON_ERROR), true, flags: JSON_THROW_ON_ERROR);

    expect($decoded['reason'])->toBe('Não respeitou os colegas');
});

it('rejects a blank reason', function (string $reason) {
    expect(fn () => Banishment::withReason($reason))->toThrow(InvalidBanReason::class, 'Invalid ban reason');

    try {
        Banishment::withReason($reason);
    } catch (InvalidBanReason $error) {
        expect($error->code())->toBe('invalid_ban_reason_blank');
    }
})->with([
    'empty' => '',
    'spaces' => '          ',
    'tabs and new lines' => "\t\n \r\n\t\n \t\n\r",
]);

it('rejects a reason shorter than the minimum', function (string $reason) {
    try {
        Banishment::withReason($reason);
        $error = null;
    } catch (InvalidBanReason $error) {
    }

    expect($error)->toBeInstanceOf(InvalidBanReason::class)
        ->and($error->code())->toBe('invalid_ban_reason_too_short');
})->with([
    'one character' => 'x',
    'one short of the minimum' => '123456789',
    'long only because of the white space around it' => "   spam     \n",
    'counted in characters, not in bytes' => 'ãããããããã',
]);

it('accepts a reason with the minimum length', function () {
    expect(Banishment::withReason('1234567890')->reason())->toBe('1234567890')
        ->and(Banishment::withReason('ãããããããããã')->reason())->toBe('ãããããããããã');
});

it('accepts a reason with the maximum length, counted in characters', function () {
    expect(Banishment::withReason(str_repeat('a', Banishment::REASON_MAX_LENGTH))->reason())
        ->toHaveLength(255)
        ->and(Banishment::withReason(str_repeat('ã', Banishment::REASON_MAX_LENGTH))->reason())
        ->toHaveLength(255);
});

it('rejects a reason longer than the maximum', function () {
    try {
        Banishment::withReason(str_repeat('a', Banishment::REASON_MAX_LENGTH + 1));
        $error = null;
    } catch (InvalidBanReason $error) {
    }

    expect($error)->toBeInstanceOf(InvalidBanReason::class)
        ->and($error->code())->toBe('invalid_ban_reason_too_long');
});
