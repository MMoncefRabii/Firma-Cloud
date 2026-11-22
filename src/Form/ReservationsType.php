<?php

namespace App\Form;

use App\Entity\Equipements;
use App\Entity\Reservations;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Symfony\Component\Validator\Constraints as Assert;


class ReservationsType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
        ->add('date_debut', DateType::class, [
            'widget' => 'single_text',
            'constraints' => [
                new Assert\NotBlank(['message' => 'La date de début est obligatoire.']),
            ],
        ])
        ->add('date_fin', DateType::class, [
            'widget' => 'single_text',
            'constraints' => [
                new Assert\NotBlank(['message' => 'La date de fin est obligatoire.']),
            ],
        ])
            ->add('prix_total', null, [
                'attr' => ['readonly' => true], // Empêche la modification manuelle
            ])
          
           
            ->add('equipement', EntityType::class, [
                'class' => Equipements::class,
                'choice_label' => 'name', // Afficher le nom au lieu de l'ID
                'disabled' => true, // Désactiver la modification
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Reservations::class,
        ]);
    }
}
