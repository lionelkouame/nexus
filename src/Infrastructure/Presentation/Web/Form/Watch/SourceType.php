<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Form\Watch;

use App\Domain\ValueObject\Watch\CheckFrequency;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<SourceData>
 */
final class SourceType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, ['label' => 'watch.name'])
            ->add('publisher', TextType::class, ['label' => 'watch.publisher'])
            ->add('address', TextType::class, ['label' => 'watch.address', 'help' => 'watch.address_help'])
            ->add('territory', TextType::class, ['label' => 'watch.territory'])
            ->add('frequency', ChoiceType::class, ['label' => 'watch.frequency_label', 'choices' => array_column(CheckFrequency::cases(), 'value'), 'choice_label' => static fn (string $value): string => 'watch.frequency.'.$value]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => SourceData::class]);
    }
}
