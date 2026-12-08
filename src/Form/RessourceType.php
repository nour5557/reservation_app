<?php

namespace App\Form;

use App\Entity\Categorie;
use App\Entity\Ressource;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class RessourceType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class)
            ->add('type', ChoiceType::class, [
                'choices' => ['Salle' => Ressource::TYPE_SALLE, 'Matériel' => Ressource::TYPE_MATERIEL],
            ])
            ->add('categorie', EntityType::class, [
                'class' => Categorie::class,
                'choice_label' => 'nom',
                'placeholder' => 'Choisir une catégorie',
                'label' => 'Catégorie',
            ])
            ->add('capacite', IntegerType::class, ['required' => false, 'label' => 'Capacité (places)'])
            ->add('etat', ChoiceType::class, [
                'label' => 'État',
                'choices' => ['Disponible' => Ressource::ETAT_DISPONIBLE, 'En maintenance' => Ressource::ETAT_MAINTENANCE],
            ])
            ->add('description', TextareaType::class, ['required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Ressource::class]);
    }
}
