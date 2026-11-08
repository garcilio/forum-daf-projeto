<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Type;

use App\Domain\AppDomainException;
use App\Domain\Identity\User\HashedPassword;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Exception\InvalidType;
use Doctrine\DBAL\Types\Exception\ValueNotConvertible;
use Doctrine\DBAL\Types\StringType;

use function get_debug_type;
use function is_string;

/**
 * Maps a {@see HashedPassword} to a VARCHAR column.
 *
 * The hash length may change over time with the "auto" hasher, so the column is
 * VARCHAR(255), as recommended by the Symfony documentation.
 *
 * @package App\Infrastructure\Persistence\Doctrine\Type
 */
final class HashedPasswordType extends StringType
{
    public const string NAME = 'hashed_password';

    private const int LENGTH = 255;

    /**
     * @inheritDoc
     */
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        $column['length'] ??= self::LENGTH;

        return parent::getSQLDeclaration($column, $platform);
    }

    /**
     * @inheritDoc
     */
    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        if ($value === null) {
            return null;
        }

        if (!$value instanceof HashedPassword) {
            throw InvalidType::new($value, self::NAME, [HashedPassword::class, 'null']);
        }

        return $value->value();
    }

    /**
     * @inheritDoc
     */
    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?HashedPassword
    {
        if ($value === null || $value instanceof HashedPassword) {
            return $value;
        }

        if (!is_string($value)) {
            throw ValueNotConvertible::new(get_debug_type($value), self::NAME);
        }

        try {
            return HashedPassword::fromHash($value);
        } catch (AppDomainException $exception) {
            throw ValueNotConvertible::new($value, self::NAME, null, $exception);
        }
    }
}
