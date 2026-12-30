<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Form\Account;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<PasswordChangeData>
 */
final class PasswordChangeType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('currentPassword', PasswordType::class, ['label' => 'password.current', 'empty_data' => '', 'attr' => ['autocomplete' => 'current-password']])
            ->add('newPassword', RepeatedType::class, [
                'type' => PasswordType::class,
                'empty_data' => '',
                'invalid_message' => 'password.mismatch',
                'options' => ['attr' => ['autocomplete' => 'new-password']],
                'first_options' => ['label' => 'password.new', 'help' => 'account.password_help'],
                'second_options' => ['label' => 'password.repeat'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => PasswordChangeData::class]);
    }
}
