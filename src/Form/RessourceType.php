<?php

namespace App\Form;

use App\Entity\Productions;
use App\Entity\Ressources;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\NotBlank;

class RessourceType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nomRessource')
            ->add('image', FileType::class, [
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
            ->add('typeRessource', ChoiceType::class, [
                'choices' => [
                    'Animale' => 'Animale',
                    'Végétale' => 'Végétale',
                ],
    
            ])
            ->add('regionRessource', ChoiceType::class, [
                'choices' => [
                    'Nord' => 'Nord',
                    'Sud' => 'Sud',
                    'Centre' => 'Centre',
                ],
    
            ])
            ->add('categorieRessource')
            ->add('etatRessource')
            ->add('ageRessource')
            
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Ressources::class,
        ]);
    }
}
