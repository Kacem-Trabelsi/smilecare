<?php

namespace App\Form;

use App\Entity\CategorieSoin;
use App\Entity\Service;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class ServiceType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $imageConstraints = [
            new Assert\Image(
                maxSize: '2M',
                mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                mimeTypesMessage: 'Veuillez uploader une image valide (JPG, PNG ou WEBP, max 2 Mo).'
            ),
        ];

        if (!$options['is_edit']) {
            array_unshift(
                $imageConstraints,
                new Assert\NotBlank(message: 'L\'upload d\'une image est obligatoire pour créer un soin.')
            );
        }

        $builder
            ->add('titre', TextType::class, [
                'label' => 'Titre du soin dentaire',
                'attr' => ['placeholder' => 'Ex: Détartrage complet & Polissage'],
            ])
            ->add('categorie', EntityType::class, [
                'class' => CategorieSoin::class,
                'choice_label' => 'nom',
                'label' => 'Catégorie',
                'placeholder' => '-- Choisir une catégorie --',
            ])
            ->add('tarif', MoneyType::class, [
                'label' => 'Tarif',
                'currency' => 'EUR',
            ])
            ->add('dureeMinutes', IntegerType::class, [
                'label' => 'Durée estimée (minutes)',
                'attr' => ['min' => 10, 'max' => 480],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description détaillée',
                'attr' => ['rows' => 4],
            ])
            ->add('imageFile', FileType::class, [
                'label' => $options['is_edit'] ? 'Nouvelle image (laisser vide pour conserver l\'actuelle)' : 'Image du soin (obligatoire)',
                'mapped' => false,
                'required' => !$options['is_edit'],
                'constraints' => $imageConstraints,
            ])
            ->add('isDisponible', CheckboxType::class, [
                'label' => 'Soin disponible à la réservation',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Service::class,
            'is_edit' => false,
        ]);
    }
}
