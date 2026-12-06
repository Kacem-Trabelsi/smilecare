<?php

namespace App\Form;

use App\Entity\Praticien;
use App\Entity\RendezVous;
use App\Repository\PraticienRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class RendezVousClientType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('praticien', EntityType::class, [
                'class' => Praticien::class,
                'query_builder' => fn (PraticienRepository $repo) => $repo->createQueryBuilder('p')
                    ->andWhere('p.isDisponible = :disp')
                    ->setParameter('disp', true)
                    ->orderBy('p.nom', 'ASC'),
                'choice_label' => fn (Praticien $p) => $p->getNomComplet() . ' — ' . $p->getSpecialite(),
                'label' => 'Praticien souhaité',
                'required' => false,
                'placeholder' => 'Indifférent (premier praticien disponible)',
            ])
            ->add('dateHeure', DateTimeType::class, [
                'label' => 'Date et heure souhaitées',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'constraints' => [
                    new Assert\GreaterThan('now', message: 'Veuillez choisir une date future.'),
                ],
                'attr' => [
                    'min' => (new \DateTimeImmutable('+1 hour'))->format('Y-m-d\TH:i'),
                ],
            ])
            ->add('notesPatient', TextareaType::class, [
                'label' => 'Motif ou informations médicales (optionnel)',
                'required' => false,
                'attr' => [
                    'rows' => 3,
                    'placeholder' => 'Allergies, sensibilité, préférence horaire...',
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => RendezVous::class,
        ]);
    }
}
