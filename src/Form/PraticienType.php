<?php

namespace App\Form;

use App\Entity\Praticien;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class PraticienType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('prenom', TextType::class, ['label' => 'Prénom'])
            ->add('nom', TextType::class, ['label' => 'Nom'])
            ->add('specialite', TextType::class, [
                'label' => 'Spécialité',
                'attr' => ['placeholder' => 'Ex: Chirurgien-dentiste, Orthodontiste'],
            ])
            ->add('email', EmailType::class, ['label' => 'Email professionnel'])
            ->add('telephone', TelType::class, ['label' => 'Téléphone', 'required' => false])
            ->add('bio', TextareaType::class, [
                'label' => 'Biographie / Parcours',
                'required' => false,
                'attr' => ['rows' => 4],
            ])
            ->add('photoFile', FileType::class, [
                'label' => 'Photo du praticien (JPG, PNG, WEBP)',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new Assert\Image(
                        maxSize: '2M',
                        mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                        mimeTypesMessage: 'Format accepté : JPG, PNG ou WEBP (max 2 Mo).'
                    ),
                ],
            ])
            ->add('isDisponible', CheckboxType::class, [
                'label' => 'Praticien actif et disponible',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Praticien::class,
        ]);
    }
}
