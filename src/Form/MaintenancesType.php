<?php

namespace App\Form;

use App\Entity\Infrastructures;
use App\Entity\Maintenances;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
class MaintenancesType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('NomMaintenance')
            ->add('typeMaintenance', ChoiceType::class, [
                'choices'  => [
                    'Préventive' => 'preventive', 
                    'Corrective' => 'corrective',
                    'Curative' => 'curative',
                    'Conditionnelle' => 'conditionnelle',
                    'Améliorative' => 'ameliorative',
                    'Urgence' => 'urgence',
                    'Modernisation' => 'modernisation',
                ],
                'expanded' => false, // Use a select dropdown (false means a single select dropdown)
                'multiple' => false, // Ensure only one selection can be made
                'label' => 'Type de maintenance', // Label for the field
                'attr' => ['class' => 'form-control'], // Add your CSS class for styling
            ])
            ->add('dateMaintenance', DateType::class, [
                'widget' => 'single_text',
                'html5' => true,
                'required' => false, // Allows blank input
                'attr' => ['class' => 'form-control'],
                'data' => new \DateTime(), // Default to today's date
            ])
            ->add('scheduledDate', DateType::class, [
                'widget' => 'single_text',
                'html5' => true,
                'required' => false,
                'label' => 'Date prévue',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('completedAt', DateType::class, [
                'widget' => 'single_text',
                'html5' => true,
                'required' => false,
                'label' => 'Date de réalisation',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('technician', TextType::class, [
                'required' => false,
                'label' => 'Technicien',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('nextMaintenanceDate', DateType::class, [
                'widget' => 'single_text',
                'html5' => true,
                'required' => false,
                'label' => 'Prochaine maintenance',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('descriptionMaintenance', TextareaType::class, [
                'attr' => [
                    'class' => 'form-control',
                    'rows' => 5,   // Set the height with rows
                    'style' => 'resize: none; overflow-y: auto;', // Prevent resizing and add scroll
                ],
                'required' => true,  // You can make this required if needed
            ])
            ->add('etatMaintenance', ChoiceType::class, [
                'choices'  => [
                    'Planifiée' => 'planifiee', 
                    'En cours' => 'en_cours',
                    'Terminée' => 'terminee',
                ],
                'expanded' => false, // Remove expanded to make it a dropdown
                'multiple' => false, // Ensure only one selection
                'label' => 'Etat de la maintenance',
                'attr' => ['class' => 'form-control'], // Add your CSS class
            ])
            ->add('coutMaintenance');
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Maintenances::class,
        ]);
    }
}