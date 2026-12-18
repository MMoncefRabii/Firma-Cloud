<?php

namespace App\Form;

use App\Entity\Project;
use App\Entity\Collaborateur;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Positive;

class ProjectType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name')
            ->add('budget', NumberType::class, [
                'scale' => 2,
                'html5' => true,
                'attr' => [
                    'min' => 0,
                    'step' => '0.01',
                ],
                'constraints' => [
                    new Positive(),
                ],
            ])
            ->add('startDate', null, [
                'widget' => 'single_text',
            ])
            ->add('endDate', null, [
                'widget' => 'single_text',
            ])
            ->add('deadline', null, [
                'widget' => 'single_text',
            ])
            ->add('state')
            ->add('description')
            ->add('collaborateurs', EntityType::class, [
                'class' => Collaborateur::class,
                'choice_label' => static fn (Collaborateur $collaborateur): string => sprintf(
                    '%s %s%s',
                    $collaborateur->getPrenomCollaborateur(),
                    $collaborateur->getNomCollaborateur(),
                    $collaborateur->isActive() ? '' : ' (inactif)'
                ),
                'multiple' => true,
                'by_reference' => false,
                'required' => false,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Project::class,
        ]);
    }
}
