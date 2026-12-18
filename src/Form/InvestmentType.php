<?php

namespace App\Form;

use App\Entity\Collaborateur;
use App\Entity\Investment;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Positive;

class InvestmentType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name')
            ->add('amount', NumberType::class, [
                'scale' => 2,
                'html5' => true,
                'attr' => ['min' => 0, 'step' => '0.01'],
                'constraints' => [new Positive()],
            ])
            ->add('investmentDate', null, [
                'widget' => 'single_text',
            ])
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
            'data_class' => Investment::class,
        ]);
    }
}
