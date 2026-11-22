<?php

namespace App\Form;

use App\Entity\Produit;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Validator\Constraints\Type;
use Symfony\Component\Validator\Constraints\Range;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Validator\Constraints\File;










class ProduitProductionType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
        ->add('imageFile', FileType::class, [
            'label' => 'Image du produit',
            'mapped' => false, // Ce champ n'est pas mappé directement à l'entité
            'required' => false, // Rendre le champ facultatif si nécessaire
            'constraints' => [
                new NotBlank([
                    'message' => 'Veuillez uploader une image.',
                    'groups' => ['create'] // Appliquer cette contrainte uniquement lors de la création
                ]),
                new File([
                    'maxSize' => '2M', // Limite la taille du fichier à 2 Mo
                    'mimeTypes' => [
                        'image/jpeg',
                        'image/png',
                        'image/gif',
                    ],
                    'mimeTypesMessage' => 'Veuillez uploader une image valide (JPEG, PNG, GIF).',
                    'groups' => ['create']
                ]),
            ],
        ])
            ->add('nomProduit', TextType::class, [
                'constraints' => [
                    new Assert\NotBlank([
                        'message' => 'Le nom du produit est obligatoire.',
                    'groups' => ['create']
                ]),
                    new Assert\Length(['min' => 3, 'minMessage' => 'Le nom doit contenir au moins 3 caractères.',]),

                    
                ],
            ])
            ->add('descriptionProduit', TextareaType::class, [
                'label' => 'Description',
                'constraints' => [
                    new Assert\NotBlank([
                        'message' => 'La description est obligatoire.',
                        'groups' => ['create']
                    ]),
                ],
            ])
            ->add('categorieCommande', TextType::class, [
                'required' => true,
                'attr' => ['readonly' => 'readonly']
            ])
            ->add('prixUnitaire', IntegerType::class, [
                'constraints' => [
                    new Assert\NotBlank([
                        'message' => 'Le prix unitaire est obligatoire.',
                        'groups' => ['create']
                    ]),
                    new Type([
                        'type' => 'numeric',
                        'message' => 'Le prix doit être un nombre.',
                    ]),
                    new Range([
                        'min' => 0,
                        'minMessage' => 'Le prix doit être supérieur ou égal à 0.',
                    ]),
                ],
            ])
            ->add('quantiteProduit', IntegerType::class, [
                'constraints' => [
                    new Assert\NotBlank([
                        'message' => 'Veuillez entrer une quantité.',
                        'groups' => ['create']
                    ]),
                    new Type([
                        'type' => 'numeric',
                        'message' => 'La quantité doit être un nombre.',
                    ]),
                    new Range([
                        'min' => 0,
                        'minMessage' => 'La quantité doit être supérieure ou égale à 0.',
                    ]),
                ],
            ])
            ->add('uniteQuantiteCommande', TextType::class, [
                'constraints' => [
                    new Assert\NotBlank([
                        'message' => "Veuillez spécifier l'unité de quantité.",
                        'groups' => ['create']
                    ]),
                ],
            ])
            ->add('idVendeur', EntityType::class, [
                'class' => User::class,
                'required' => true,
                'choice_label' => 'username', 
                'disabled' => true,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Produit::class,
        ]);
    }
}
