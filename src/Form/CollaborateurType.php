<?php

namespace App\Form;

use App\Entity\Collaborateur;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\NotBlank;

class CollaborateurType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nomCollaborateur')
            ->add('prenomCollaborateur')
            ->add('emailCollaborateur')
            ->add('telephoneCollaborateur')
            ->add('adresseCollaborateur')
            ->add('typeCollaborateur', ChoiceType::class, [
                'label' => 'Type de Collaborateur',
                'choices' => [
                    'Expert en agriculture' => 'Expert en agriculture',
                    'Agent de maintenance' => 'Agent de maintenance',
                    'Investisseur' => 'Investisseur',
                ],
                'placeholder' => 'Choisissez un type',
            ])
            ->add('active', CheckboxType::class, [
                'label' => 'Collaborateur actif',
                'required' => false,
            ])
            ->add('image', FileType::class, [
                'label' => 'Image du collaborateur',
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
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Collaborateur::class,
        ]);
    }
}
