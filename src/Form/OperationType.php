<?php

namespace App\Form;

use App\Entity\Depenses;
use App\Entity\Operation;
use App\Entity\Revenus;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Validator\Constraints\Choice;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;


class OperationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
        ->add('moyen', ChoiceType::class, [
            'choices' => [
                'chèque' => 'chèque',
                'espèce' => 'espèce',
               
            ],

        ])
            ->add('statut', ChoiceType::class, [
                'choices' => [
                    'en attente' => 'en attente',
                    'validée' => 'validée',
                    'annulée' => 'annulée',
                ],
    
            ])
            ->add('description')
            ->add('idRevenu', EntityType::class, [
                'class' => Revenus::class,
                'choice_label' => 'typeRevenu',
                'placeholder' => 'Sélectionner un revenu',
            ])
           
            ->add('idDepense', EntityType::class, [
                'class' => Depenses::class,
                'choice_label' => 'typeDepense',
                'placeholder' => 'Sélectionner une dépense',
            ]);
            
           
        
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Operation::class,
        ]);
    }
}
