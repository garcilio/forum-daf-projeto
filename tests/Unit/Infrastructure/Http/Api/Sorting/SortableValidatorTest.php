<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Http\Api\Sorting;

use App\Application\Identity\ListUsers\UserSortField;
use App\Infrastructure\Http\Api\Sorting\Sortable;
use App\Infrastructure\Http\Api\Sorting\SortableValidator;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Exception\InvalidArgumentException;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Component\Validator\Exception\UnexpectedValueException;
use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\Component\Validator\Test\ConstraintValidatorTestCase;
use stdClass;

/**
 * @extends ConstraintValidatorTestCase<SortableValidator>
 */
final class SortableValidatorTest extends ConstraintValidatorTestCase
{
    protected function createValidator(): SortableValidator
    {
        return new SortableValidator();
    }

    public function testNothingIsNoSort(): void
    {
        $this->validator->validate(null, new Sortable(UserSortField::class));

        $this->assertNoViolation();
    }

    public function testBlankIsNoSort(): void
    {
        $this->validator->validate('', new Sortable(UserSortField::class));
        $this->validator->validate('   ', new Sortable(UserSortField::class));

        $this->assertNoViolation();
    }

    public function testTheFieldsOfTheListAreValid(): void
    {
        $this->validator->validate('-name,email', new Sortable(UserSortField::class));

        $this->assertNoViolation();
    }

    public function testAFieldThatIsNotOfTheListIsNotValid(): void
    {
        $this->validator->validate('name,password', new Sortable(UserSortField::class));

        $this->buildViolation('The list cannot be sorted by "password". It can be sorted by: name, email.')
            ->assertRaised();
    }

    public function testARepeatedFieldIsNotValid(): void
    {
        $this->validator->validate('name,-name', new Sortable(UserSortField::class));

        $this->buildViolation('The list cannot be sorted by "name" twice.')->assertRaised();
    }

    public function testAFieldWithNoNameIsNotValid(): void
    {
        $this->validator->validate('name,', new Sortable(UserSortField::class));

        $this->buildViolation('The sort has a field with no name.')->assertRaised();
    }

    public function testItIsAConstraintOnlyOfItsOwn(): void
    {
        $this->expectException(UnexpectedTypeException::class);

        $this->validator->validate('name', new NotNull());
    }

    public function testItOnlyValidatesText(): void
    {
        $this->expectException(UnexpectedValueException::class);

        $this->validator->validate(new stdClass(), new Sortable(UserSortField::class));
    }

    public function testTheConstraintKnowsItsValidator(): void
    {
        $constraint = new Sortable(UserSortField::class);

        $this->assertSame(SortableValidator::class, $constraint->validatedBy());
        $this->assertSame(UserSortField::class, $constraint->fields);
        $this->assertSame(Constraint::PROPERTY_CONSTRAINT, $constraint->getTargets());
    }

    public function testTheFieldsMustBeAnEnum(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Sortable(stdClass::class);
    }
}