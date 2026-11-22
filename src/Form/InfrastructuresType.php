<?php

namespace App\Form;

use App\Entity\Infrastructures;
use App\Entity\Maintenances;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;



class InfrastructuresType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nomInfrastructure', TextType::class)
            ->add('typeInfrastructure', ChoiceType::class, [
                'choices'  => [
                    'Panneaux solaires' => 'panneaux solaires',
                    'Pompes à eau' => 'pompes a eau',
                    'Silos' => 'silos',
                    'Équipement de récolte' => 'equipement ',
                ],
                'expanded' => false, // Dropdown style
                'multiple' => false, // Only one option can be selected
                'label' => 'Type d\'Infrastructure',
                'attr' => ['class' => 'form-control'], // Add your CSS class
            ])
            ->add('descriptionInfrastructure', TextareaType::class, [
                'attr' => [
                    'class' => 'form-control', // Bootstrap class for styling
                    'rows' => 5, // Adjust number of visible lines
                    'style' => 'resize: none;', // Disable resizing
                ],
                'label' => 'Description de l\'Infrastructure',
            ])
            ->add('etatInfrastructure', ChoiceType::class, [
                'choices'  => [
                    'En bon état' => 'en bonne etat',
                    'En maintenance' => 'en maintenance',
                    'Hors service' => 'hors service',
                    
                ],
                'expanded' => false, // Utiliser un select (dropdown)
                'multiple' => false, // Une seule option peut être sélectionnée
                'label' => 'État de l\'Infrastructure',
                'attr' => ['class' => 'form-control'],
            ])
            
            ->add('idUser', EntityType::class, [
                'label' => false,
                'class' => User::class,
                'choice_label' => 'id', 
                'attr' => ['style' => 'display:none'],// Choose the appropriate field to represent User
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Infrastructures::class,
        ]);
    }
}
