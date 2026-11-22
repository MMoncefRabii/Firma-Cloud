<?php

namespace App\Form;

use App\Entity\Equipements;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Validator\Constraints\NotBlank;
class EquipementsType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name',null,[
                'mapped' => true,
                'required' => true,
                
            ])
            
            ->add('etat', ChoiceType::class, [
                'choices' => [
                    'Bonne' => 'bonne',
                    'Moyenne' => 'moyenne',
                    'Mauvaise' => 'mauvaise',
                ],
                'label' => 'État de l\'équipement',
                'required' => true,
                'expanded' => false, // false for dropdown, true for radio buttons
                'multiple' => false, // Only one selection
            ])
            
            ->add('pricePerDay', null, [
                'mapped' => true,
                'label' => 'prix par Jour', 
                'required' => true,
                'constraints' => [
                    new NotBlank([
                        'message' => 'le prix est obligatoire',
                    ])],
            ])
            ->add('descriptionE', TextareaType::class, [
                'mapped' => true,
                'label' => 'Description',
                'attr' => [
                    'rows' => 5, // Set the number of rows for the textarea
                    'placeholder' => 'Enter une description pour votre equipement...',
                    'style' => 'resize: none;'
                ],
            ])
           
            ->add('localisation')
            ->add('imageFile', FileType::class, [
                
                'label' => 'inserer une image ',
                'mapped' => false, 
                'required' => true,
                'constraints' => [
                    new NotBlank([
                        'message' => 'Veuillez télécharger une image.',
                    ]),
                    new File([
                        'maxSize' => '100M',
                        'mimeTypes' => ['image/jpeg', 'image/png', 'image/webp'],
                        'mimeTypesMessage' => 'Please upload a valid image (JPEG, PNG, WEBP)',
                    ])
                ],
            ])
            ->add('isAvailable', CheckboxType::class, [
                'label' => 'Available',
                'required' => false,
                'data' => true,  // Default value to true (checked)
                'attr' => ['style' => 'display:none;'],  // Hide the checkbox from the user
            ])
           
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Equipements::class,
        ]);
    }
}
