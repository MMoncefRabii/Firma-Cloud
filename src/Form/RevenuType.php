<?php
namespace App\Form;

use App\Entity\Productions;
use App\Entity\Revenus;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class RevenuType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // Get the user from the options
        $user = $options['user'];
        $includeAll = $options['include_all'];

        $builder
            ->add('typeRevenu')
            ->add('dateRevenu', null, [
                'widget' => 'single_text',
            ])
            ->add('descriptionRevenu')
            ->add('montantRevenu')
            ->add('idProduction', EntityType::class, [
                'class' => Productions::class,
                'choice_label' => 'nomProduction',
                'query_builder' => function ($er) use ($user, $includeAll) {
                    $queryBuilder = $er->createQueryBuilder('p');
                    if (!$includeAll) {
                        $queryBuilder->innerJoin('p.ressource', 'r')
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
            'data_class' => Revenus::class,
            'user' => null, // Define the user option here
            'include_all' => false,
        ]);
    }
}
