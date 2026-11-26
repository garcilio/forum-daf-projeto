<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Forum;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * AskQuestionFormType
 *
 * The "Ask a question" form: a title and a body.
 *
 * @package App\Infrastructure\Http\Forum
 */
final class AskQuestionFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'help' => "Be specific and imagine you're asking another developer.",
                'attr' => [
                    'maxlength' => AskQuestionData::TITLE_MAX_LENGTH,
                    'placeholder' => 'e.g. How do I return a JSON 401 from a Symfony authenticator?',
                ],
            ])
            ->add('body', TextareaType::class, [
                'help' => sprintf(
                    'Describe the problem, what you tried and what you expected. Minimum %d characters.',
                    AskQuestionData::BODY_MIN_LENGTH,
                ),
                'attr' => ['rows' => 11],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => AskQuestionData::class]);
    }
}
