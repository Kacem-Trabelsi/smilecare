<?php

namespace App\Form;

use App\Entity\Avis;
use App\Entity\Service;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class AvisType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        if ($options['is_admin']) {
            $builder->add('service', EntityType::class, [
                'class' => Service::class,
                'choice_label' => 'titre',
                'label' => 'Soin concerné',
            ]);
        }

        $builder
            ->add('note', ChoiceType::class, [
                'label' => 'Note (sur 5)',
                'choices' => [
                    '5 étoiles - Excellent' => 5,
                    '4 étoiles - Très bien' => 4,
                    '3 étoiles - Satisfaisant' => 3,
                    '2 étoiles - Moyen' => 2,
                    '1 étoile - Insuffisant' => 1,
                ],
            ])
            ->add('commentaire', TextareaType::class, [
                'label' => 'Votre avis',
                'attr' => ['rows' => 4, 'placeholder' => 'Partagez votre expérience au cabinet...'],
            ]);

        if ($options['is_admin']) {
            $builder->add('estApprouve', CheckboxType::class, [
                'label' => 'Avis approuvé (visible publiquement)',
                'required' => false,
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Avis::class,
            'is_admin' => false,
        ]);
    }
}
