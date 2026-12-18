<?php

namespace App\Form;

use App\Entity\Productions;
use App\Entity\Rentabilite;
use App\Entity\Ressources;
use App\Entity\Revenus;
use App\Repository\RessourcesRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;

class ProductionsType extends AbstractType
{
    private $security;
    
    public function __construct(Security $security)
    {
        $this->security = $security;
    }
    
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $user = $this->security->getUser();
        $isAdmin = $this->security->isGranted('ROLE_ADMIN');
        
        $builder
            ->add('nomProduction')
            ->add('dateProduction', null, [
                'widget' => 'single_text',
            ])
            ->add('quantiteProduction')
            ->add('unitProduction', ChoiceType::class, [
                'label' => 'Unité',
                'choices' => [
                    'Pièce' => 'piece',
                    'Kilogramme' => 'kg',
                    'Gramme' => 'g',
                    'Litre' => 'l',
                    'Tonne' => 'tonne',
                    'Sachet' => 'sachet',
                ],
                'placeholder' => 'Choisir une unité',
            ])
            ->add('cost', NumberType::class, [
                'label' => 'Coût',
                'required' => false,
                'scale' => 2,
            ])
            ->add('status', ChoiceType::class, [
                'label' => 'Statut',
                'choices' => [
                    'Planifiée' => 'Planifiée',
                    'En cours' => 'En cours',
                    'Terminée' => 'Terminée',
                    'Annulée' => 'Annulée',
                ],
            ])
            ->add('qualiteProduction')
            ->add('typeProduction')
            ->add('ressource', EntityType::class, [
                'class' => Ressources::class,
                'choice_label' => 'nomRessource', // Affiche le nom de la ressource dans le formulaire
                'choice_value' => 'id', // Stocke l'ID en base de données
                'query_builder' => function (RessourcesRepository $ressourcesRepository) use ($user, $isAdmin) {
                    $queryBuilder = $ressourcesRepository->createQueryBuilder('r');
                    if (!$isAdmin) {
                        $queryBuilder->where('r.idUser = :idUser')->setParameter('idUser', $user);
                    }

                    return $queryBuilder;
                },
                'placeholder' => 'Choisir une ressource',
            ])
            //->add('idRevenu', EntityType::class, [
                //'class' => Revenus::class,
                //'choice_label' => 'id',
            //])
            //->add('idRentabilite', EntityType::class, [
                //'class' => Rentabilite::class,
                //'choice_label' => 'id',
            //])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Productions::class,
        ]);
    }
}