<?php

namespace App\Form;

use App\Entity\Reservation;
use App\Entity\Ressource;
use App\Repository\RessourceRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ReservationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('ressource', EntityType::class, [
                'class' => Ressource::class,
                'choice_label' => 'nom',
                'placeholder' => 'Choisir une ressource',
                'query_builder' => fn (RessourceRepository $r) => $r->createQueryBuilder('r')
                    ->where('r.etat = :e')
                    ->setParameter('e', Ressource::ETAT_DISPONIBLE)
                    ->orderBy('r.nom', 'ASC'),
            ])
            ->add('dateDebut', DateTimeType::class, [
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'label' => 'Début',
            ])
            ->add('dateFin', DateTimeType::class, [
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'label' => 'Fin',
            ])
            ->add('motif', TextType::class);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Reservation::class]);
    }
}
