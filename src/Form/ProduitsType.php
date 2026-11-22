<?php

namespace App\Form;

use App\Entity\User;
use App\Entity\Produit;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\Type;
use Symfony\Component\Validator\Constraints\Range;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;










class ProduitsType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {

        // Utiliser l'option is_edit pour adapter le formulaire
        $isEdit = $options['is_edit'];


        $builder
        ->add('imageFile', FileType::class, [
            'label' => 'Image du produit',
            'mapped' => false, // Ce champ n'est pas mappé directement à l'entité
            'required' => !$options['is_edit'], // Facultatif en mode édition, obligatoire en mode création
            'empty_data' => '',
            'constraints' => $options['is_edit'] ? [] :[
                new NotBlank([
                    'message' => 'Veuillez uploader une image.',
                    'groups' => ['create','update'] // Appliquer cette contrainte uniquement lors de la création
                    
                ]),
                new File([
                    'maxSize' => '2M', // Limite la taille du fichier à 2 Mo
                    'mimeTypes' => [
                        'image/jpeg',
                        'image/png',
                        'image/gif',
                    ],
                    'mimeTypesMessage' => 'Veuillez uploader une image valide (JPEG, PNG, GIF).',
                    
                ]),
            ],
        ])
            ->add('nomProduit', TextType::class, [
                'label' => 'Nom du produit',
                'required' => true, // Champ obligatoire
                'empty_data' => '',
                'constraints' => [
                    new Assert\NotBlank([
                        'message' => 'Le nom du produit est obligatoire.',
                    'groups' => ['create','update']
                ]),
                    new Assert\Length(['min' => 3,'max' => 100, 'minMessage' => 'Le nom doit contenir au moins 3 caractères.',]),

                    
                ],
            ])
            ->add('descriptionProduit', TextareaType::class, [
                'label' => 'Description',
                'required' => true, // Champ obligatoire
                'empty_data' => '',
                'constraints' => [
                    new Assert\NotBlank([
                        'message' => 'La description est obligatoire.',
                        'groups' => ['create','update']
                    ]),
                ],
            ])
            ->add('categorieCommande', ChoiceType::class, [
                'label' => 'Catégorie',
                'required' => true, // Champ obligatoire
                'empty_data' => '',
                'choices' => [
                    'Végétale' => 'végétale',
                    'Animal' => 'animal',
                    'Matériel' => 'matériel',
                ],
                'constraints' => [
                    new Assert\NotBlank([
                        'message' => 'Veuillez choisir une catégorie.',
                        'groups' => ['create','update']
                    ]),
                ],
            ])
            ->add('prixUnitaire', IntegerType::class, [
                'empty_data' => 0,
                'required' => true, // Champ obligatoire
                'constraints' => [
                    new Assert\NotBlank([
                        'message' => 'Le prix unitaire est obligatoire.',
                        'groups' => ['create','update']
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
                'empty_data' => 0,
                'required' => true, // Champ obligatoire
                'constraints' => [
                    new Assert\NotBlank([
                        'message' => 'Veuillez entrer une quantité.',
                        'groups' => ['create','update']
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
                'empty_data' => '',
                'required' => true, // Champ obligatoire
                'constraints' => [
                    new Assert\NotBlank([
                        'message' => "Veuillez spécifier l'unité de quantité.",
                        'groups' => ['create','update']
                    ]),
                ],
            ])
           
        
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Produit::class,
            'is_edit' => false, // Définir l'option is_edit avec une valeur par défaut

        ]);
        // Optionnel : Définir le type de l'option is_edit
        $resolver->setAllowedTypes('is_edit', 'bool');
    }
}
