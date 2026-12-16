<?php

namespace App\Form;

use App\Entity\Depenses;
use App\Entity\Operation;
use App\Entity\Revenus;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Validator\Constraints\Choice;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Doctrine\ORM\EntityRepository;


class OperationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
        ->add('moyen', ChoiceType::class, [
            'choices' => [
                'chèque' => 'chèque',
                'espèce' => 'espèce',
               
            ],

        ])
            ->add('statut', ChoiceType::class, [
                'choices' => [
                    'en attente' => 'en attente',
                    'validée' => 'validée',
                    'annulée' => 'annulée',
                ],
    
            ])
            ->add('description')
            ->add('idRevenu', EntityType::class, [
                'class' => Revenus::class,
                'choice_label' => 'typeRevenu',
                'placeholder' => 'Sélectionner un revenu',
                'query_builder' => function (EntityRepository $repository) use ($options): \Doctrine\ORM\QueryBuilder {
                    $queryBuilder = $repository->createQueryBuilder('revenue');
                    if (!$options['include_all']) {
                        $queryBuilder->join('revenue.idProduction', 'production')
                            ->join('production.ressource', 'resource')
                            ->andWhere('resource.idUser = :owner')
                            ->setParameter('owner', $options['user']);
                    }

                    return $queryBuilder;
                },
            ])
           
            ->add('idDepense', EntityType::class, [
                'class' => Depenses::class,
                'choice_label' => 'typeDepense',
                'placeholder' => 'Sélectionner une dépense',
                'query_builder' => function (EntityRepository $repository) use ($options): \Doctrine\ORM\QueryBuilder {
                    $queryBuilder = $repository->createQueryBuilder('expense');
                    if (!$options['include_all']) {
                        $queryBuilder->join('expense.idProduction', 'production')
                            ->join('production.ressource', 'resource')
                            ->andWhere('resource.idUser = :owner')
                            ->setParameter('owner', $options['user']);
                    }

                    return $queryBuilder;
                },
            ]);
            
           
        
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Operation::class,
            'user' => null,
            'include_all' => false,
        ]);
    }
}
