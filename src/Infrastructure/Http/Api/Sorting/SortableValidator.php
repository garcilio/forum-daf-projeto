<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Api\Sorting;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Component\Validator\Exception\UnexpectedValueException;

/**
 * SortableValidator
 *
 * @package App\Infrastructure\Http\Api\Sorting
 */
final class SortableValidator extends ConstraintValidator
{
    /**
     * @inheritDoc
     */
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof Sortable) {
            throw new UnexpectedTypeException($constraint, Sortable::class);
        }

        if ($value === null) {
            return;
        }

        if (!is_string($value)) {
            throw new UnexpectedValueException($value, 'string');
        }

        if (trim($value) === '') {
            return;
        }

        try {
            SortParser::parse($value, $constraint->fields);
        } catch (InvalidSort $invalid) {
            $this->context->buildViolation($invalid->getMessage())->addViolation();
        }
    }
}
