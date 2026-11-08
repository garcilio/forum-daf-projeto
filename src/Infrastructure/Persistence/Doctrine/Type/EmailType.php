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
use App\Domain\Identity\User\Email;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Exception\InvalidType;
use Doctrine\DBAL\Types\Exception\ValueNotConvertible;
use Doctrine\DBAL\Types\StringType;

use function get_debug_type;
use function is_string;

/**
 * Maps an {@see Email} to a VARCHAR column, as long as the longest valid address.
 *
 * @package App\Infrastructure\Persistence\Doctrine\Type
 */
final class EmailType extends StringType
{
    public const string NAME = 'email';

    /**
     * @inheritDoc
     */
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        $column['length'] ??= Email::MAX_LENGTH;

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

        if (!$value instanceof Email) {
            throw InvalidType::new($value, self::NAME, [Email::class, 'null']);
        }

        return $value->value();
    }

    /**
     * @inheritDoc
     */
    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?Email
    {
        if ($value === null || $value instanceof Email) {
            return $value;
        }

        if (!is_string($value)) {
            throw ValueNotConvertible::new(get_debug_type($value), self::NAME);
        }

        try {
            return Email::fromString($value);
        } catch (AppDomainException $exception) {
            throw ValueNotConvertible::new($value, self::NAME, null, $exception);
        }
    }
}
