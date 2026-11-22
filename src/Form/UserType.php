<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;


class UserType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
{
    $builder
        ->add('username', TextType::class, [
            'label' => false,
            'attr' => [
                'class' => 'custom-input',
                'placeholder' => 'Nom',
                'autocomplete' => 'off'
            ],
            // ... constraints
        ])
        ->add('surnameUser', TextType::class, [
            'label' => false,
            'attr' => [
                'class' => 'custom-input',
                'placeholder' => 'Prénom',
                'autocomplete' => 'off'
            ],
            // ... constraints
        ])
        ->add('userAddress', TextType::class, [
            'label' => false,
            'attr' => [
                'class' => 'custom-input',
                'placeholder' => 'Adresse',
                'autocomplete' => 'off'
            ],
            // ... constraints
        ])
        ->add('userDateBorn', DateType::class, [
            'label' => false,
            'widget' => 'single_text',
            'attr' => [
                'class' => 'custom-input',
                'placeholder' => 'Date de naissance'
            ],
            // ... constraints
        ])
        ->add('userPhone', TextType::class, [
            'label' => false,
            'attr' => [
                'class' => 'custom-input',
                'placeholder' => 'Téléphone',
                'autocomplete' => 'off'
            ],
            // ... constraints
        ])
        ->add('roles', ChoiceType::class, [
            'label' => false,
            'choices' => [
                'Sélectionnez un rôle' => '',
                'Agriculteur' => 'ROLE_AGRICULTEUR',
                'Fournisseur' => 'ROLE_FOURNISSEUR',
                'Client' => 'ROLE_CLIENT',
            ],
            'multiple' => true,
            'attr' => [
                'class' => 'custom-input role-select'
            ],

        ])
        ->add('email', EmailType::class, [
            'label' => false,
            'attr' => [
                'class' => 'custom-input',
                'placeholder' => 'Email',
                'autocomplete' => 'off'
            ],
            // ... constraints
        ])

       
        ->add('submit', SubmitType::class, [
            'label' => 'Créer un compte',
            'attr' => [
                'class' => 'submit-button oracle-btn',
            ],
        ]);
        
}

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
        ]);
    }

}
