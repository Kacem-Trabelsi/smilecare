<?php

namespace App\Form;

use App\Entity\Praticien;
use App\Entity\RendezVous;
use App\Entity\Service;
use App\Entity\User;
use App\Repository\UserRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class RendezVousAdminType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('client', EntityType::class, [
                'class' => User::class,
                'query_builder' => fn (UserRepository $repo) => $repo->createQueryBuilder('u')
                    ->andWhere('u.roles NOT LIKE :adminRole')
                    ->andWhere('u.roles NOT LIKE :secRole')
                    ->andWhere('u.roles NOT LIKE :docRole')
                    ->setParameter('adminRole', '%ROLE_ADMIN%')
                    ->setParameter('secRole', '%ROLE_SECRETAIRE%')
                    ->setParameter('docRole', '%ROLE_DOCTEUR%')
                    ->orderBy('u.nom', 'ASC'),
                'choice_label' => fn (User $u) => $u->getNomComplet() . ' (' . $u->getEmail() . ')',
                'label' => 'Patient',
            ])
            ->add('service', EntityType::class, [
                'class' => Service::class,
                'choice_label' => fn (Service $s) => $s->getTitre() . ' - ' . $s->getTarif() . ' €',
                'label' => 'Soin dentaire',
            ])
            ->add('praticien', EntityType::class, [
                'class' => Praticien::class,
                'choice_label' => fn (Praticien $p) => $p->getNomComplet() . ' (' . $p->getSpecialite() . ')',
                'label' => 'Praticien',
                'required' => false,
                'placeholder' => '-- Non assigné --',
            ])
            ->add('dateHeure', DateTimeType::class, [
                'label' => 'Date et heure du rendez-vous',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
            ])
            ->add('statut', ChoiceType::class, [
                'label' => 'Statut',
                'choices' => RendezVous::STATUTS,
            ])
            ->add('prixTotal', MoneyType::class, [
                'label' => 'Montant total',
                'currency' => 'EUR',
            ])
            ->add('notesPatient', TextareaType::class, [
                'label' => 'Notes / Remarques',
                'required' => false,
                'attr' => ['rows' => 3],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => RendezVous::class,
        ]);
    }
}
