<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Form\Watch;

use App\Domain\ValueObject\Watch\ChangeNature;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<SourceChangeData>
 */
final class SourceChangeType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nature', ChoiceType::class, ['label' => 'watch.nature_label', 'choices' => array_column(ChangeNature::cases(), 'value'), 'choice_label' => static fn (string $value): string => 'watch.nature.'.$value])
            ->add('reference', TextType::class, ['label' => 'watch.reference'])
            ->add('summary', TextareaType::class, ['label' => 'watch.summary', 'attr' => ['rows' => 6]])
            ->add('limits', TextareaType::class, ['label' => 'watch.limits', 'required' => false, 'help' => 'watch.limits_help', 'attr' => ['rows' => 3]]);
        foreach (['publishedOn' => 'watch.published_on', 'inForceOn' => 'watch.in_force_on', 'appliesOn' => 'watch.applies_on', 'transposedBy' => 'watch.transposed_by'] as $field => $label) {
            $builder->add($field, DateType::class, ['label' => $label, 'required' => false, 'widget' => 'single_text', 'input' => 'string', 'input_format' => 'Y-m-d']);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => SourceChangeData::class]);
    }
}
