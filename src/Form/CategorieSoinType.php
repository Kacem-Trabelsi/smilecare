<?php

namespace App\Form;

use App\Entity\CategorieSoin;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class CategorieSoinType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class, [
                'label' => 'Nom de la catégorie',
                'attr' => ['placeholder' => 'Ex: Implantologie'],
            ])
            ->add('slug', TextType::class, [
                'label' => 'Slug URL (optionnel, généré automatiquement si vide)',
                'required' => false,
                'attr' => ['placeholder' => 'ex: implantologie'],
            ])
            ->add('icone', TextType::class, [
                'label' => 'Icône Bootstrap (ex: bi-stars, bi-shield-plus)',
                'required' => false,
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => false,
                'attr' => ['rows' => 3],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => CategorieSoin::class,
        ]);
    }
}
