<?php

namespace App\Form;

use App\Entity\Employes;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\NotBlank;

class EmployesType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nomEmploye')
            ->add('prenomEmploye')
            ->add('sexeEmploye', ChoiceType::class, [
                'choices' => [
                    'Homme' => 'Homme',
                    'Femme' => 'Femme',
                ],
    
            ])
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
            ->add('dateNaissanceEmploye', null, [
                'widget' => 'single_text',
            ])
            ->add('dateEmbauche', null, [
                'widget' => 'single_text',
            ])
            ->add('salaire')
            ->add('fonction')
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Employes::class,
        ]);
    }
}
