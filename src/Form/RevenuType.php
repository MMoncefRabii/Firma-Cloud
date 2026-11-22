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
                'query_builder' => function ($er) use ($user) {
                    return $er->createQueryBuilder('p')
                        ->innerJoin('p.ressource', 'r') // Join the Ressource table
                        ->where('r.idUser = :user') // Filter by the user associated with the resource
                        ->setParameter('user', $user);
                },
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Revenus::class,
            'user' => null, // Define the user option here
        ]);
    }
}
