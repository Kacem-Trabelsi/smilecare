<?php

namespace App\Form;

use App\Entity\Facture;
use App\Entity\RendezVous;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class FactureType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('rendezVous', EntityType::class, [
                'class' => RendezVous::class,
                'choice_label' => fn (RendezVous $r) => $r->getReference() . ' — ' . $r->getClient()?->getNomComplet() . ' (' . $r->getService()?->getTitre() . ')',
                'label' => 'Rendez-vous associé',
                'disabled' => $options['is_edit'],
            ])
            ->add('montant', MoneyType::class, [
                'label' => 'Montant TTC',
                'currency' => 'EUR',
            ])
            ->add('statut', ChoiceType::class, [
                'label' => 'Statut de paiement',
                'choices' => Facture::STATUTS,
            ])
            ->add('modePaiement', ChoiceType::class, [
                'label' => 'Mode de paiement',
                'choices' => Facture::MODES_PAIEMENT,
                'required' => false,
                'placeholder' => '-- Non renseigné --',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Facture::class,
            'is_edit' => false,
        ]);
    }
}
