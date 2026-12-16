<?php

namespace App\Form;

use App\Entity\Depenses;
use App\Entity\Productions;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Doctrine\ORM\EntityRepository;


class DepensesType extends AbstractType
{
   public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $user = $options['user'];
        $includeAll = $options['include_all'];

        $builder
            ->add('typeDepense')
            ->add('dateDepense', null, [
                'widget' => 'single_text',
            ])
            ->add('descriptionDepense')
            ->add('montantDepense')
            ->add('idProduction', EntityType::class, [
                'class' => Productions::class,
                'choice_label' => 'nomProduction',
                'query_builder' => function (EntityRepository $er) use ($user, $includeAll) {
                    $queryBuilder = $er->createQueryBuilder('p');
                    if (!$includeAll) {
                        $queryBuilder->join('p.ressource', 'r')
                            ->where('r.idUser = :user')
                            ->setParameter('user', $user);
                    }

                    return $queryBuilder;
                },
            ]);
    }


    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Depenses::class,
            'user' => null,
            'include_all' => false,
        ]);
    }
}
