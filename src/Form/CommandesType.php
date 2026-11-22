<?php

namespace App\Form;

use App\Entity\Commande;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Validator\Constraints as Assert;

class CommandesType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
        ->add('etatCommande', ChoiceType::class, [
            'label' => 'État de la commande',
            'required' => true, // Champ obligatoire
            'choices' => [
                'En cours' => 'En cours',
                'Validée' => 'Validée',
                'Annulée' => 'Annulée',
            ],
            'constraints' => [
                new Assert\NotBlank([
                    'message' => 'Veuillez choisir un état pour la commande.',
                    'groups' => ['update'],
                ]),
            ],
        ])
        ->add('modePaiement', ChoiceType::class, [
            'choices' => [
                'Paiement à la livraison' => 'livraison',
                'Paiement par carte bancaire' => 'carte',
            ],
            'label' => 'Mode de paiement',
            'required' => true,
        ])
            ->add('adresseCommande', TextType::class, [
                'label' => 'Adresse de la commande',
                'required' => true, // Champ obligatoire
                'empty_data' => '',
                'constraints' => [
                    new Assert\NotBlank([
                        'message' => 'Veuillez entrer une adresse.',
                        'groups' => ['update'],
                    ]),
                    new Assert\Length([
                        'min' => 5,
                        'max' => 255,
                        'minMessage' => 'adresse doit contenir au moins 5 caractères.',
                        'groups' => ['update'],
                    ]),
                ],
            ]);
            
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Commande::class,
            'validation_groups' => ['update'], // Appliquer le groupe de validation 'update'

        ]);
    }
}
