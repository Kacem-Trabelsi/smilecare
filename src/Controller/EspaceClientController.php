<?php

namespace App\Controller;

use App\Entity\Avis;
use App\Entity\Facture;
use App\Entity\RendezVous;
use App\Entity\User;
use App\Form\AvisType;
use App\Form\ProfileFormType;
use App\Repository\AvisRepository;
use App\Repository\FactureRepository;
use App\Repository\RendezVousRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/espace-client')]
#[IsGranted('ROLE_USER')]
class EspaceClientController extends AbstractController
{
    #[Route('', name: 'app_espace_client', methods: ['GET', 'POST'])]
    public function profil(Request $request, EntityManagerInterface $em): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $form = $this->createForm(ProfileFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Vos informations personnelles ont été mises à jour.');

            return $this->redirectToRoute('app_espace_client');
        }

        return $this->render('front/espace_client/profil.html.twig', [
            'form' => $form,
            'user' => $user,
        ]);
    }

    #[Route('/rendez-vous', name: 'app_espace_client_rdv', methods: ['GET'])]
    public function rendezVous(RendezVousRepository $repository): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        return $this->render('front/espace_client/rendez_vous.html.twig', [
            'rendezVousList' => $repository->findByClient($user),
        ]);
    }

    #[Route('/rendez-vous/{id}/annuler', name: 'app_espace_client_rdv_cancel', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function cancelRendezVous(RendezVous $rdv, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('cancel_rdv_' . $rdv->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('app_espace_client_rdv');
        }

        // Contrôle strict d'appartenance (protection IDOR)
        if ($rdv->getClient() !== $this->getUser()) {
            throw $this->createAccessDeniedException('Vous ne pouvez pas annuler ce rendez-vous.');
        }

        if (in_array($rdv->getStatut(), [RendezVous::STATUT_EN_ATTENTE, RendezVous::STATUT_CONFIRME], true)) {
            $rdv->setStatut(RendezVous::STATUT_ANNULE);
            if ($rdv->getFacture() !== null && $rdv->getFacture()->getStatut() === Facture::STATUT_IMPAYEE) {
                $rdv->getFacture()->setStatut(Facture::STATUT_ANNULEE);
            }
            $em->flush();
            $this->addFlash('success', 'Votre rendez-vous a été annulé.');
        } else {
            $this->addFlash('warning', 'Ce rendez-vous ne peut plus être annulé.');
        }

        return $this->redirectToRoute('app_espace_client_rdv');
    }

    #[Route('/factures', name: 'app_espace_client_factures', methods: ['GET'])]
    public function factures(FactureRepository $repository): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        return $this->render('front/espace_client/factures.html.twig', [
            'factures' => $repository->findByClient($user),
        ]);
    }

    #[Route('/factures/{id}/payer', name: 'app_espace_client_facture_pay', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function payerFacture(Facture $facture, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('pay_client_facture_' . $facture->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('app_espace_client_factures');
        }

        if ($facture->getRendezVous()?->getClient() !== $this->getUser()) {
            throw $this->createAccessDeniedException('Accès refusé à cette facture.');
        }

        if ($facture->getStatut() === Facture::STATUT_IMPAYEE) {
            $facture->setStatut(Facture::STATUT_PAYEE);
            $facture->setModePaiement('carte');
            $facture->setDatePaiement(new \DateTimeImmutable());
            $em->flush();
            $this->addFlash('success', 'Facture ' . $facture->getNumero() . ' réglée avec succès.');
        }

        return $this->redirectToRoute('app_espace_client_factures');
    }

    #[Route('/avis', name: 'app_espace_client_avis', methods: ['GET'])]
    public function mesAvis(AvisRepository $repository): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        return $this->render('front/espace_client/avis.html.twig', [
            'avisList' => $repository->findBy(['auteur' => $user], ['createdAt' => 'DESC']),
        ]);
    }

    #[Route('/avis/{id}/modifier', name: 'app_espace_client_avis_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function editAvis(Avis $avis, Request $request, EntityManagerInterface $em): Response
    {
        if ($avis->getAuteur() !== $this->getUser()) {
            throw $this->createAccessDeniedException('Vous ne pouvez modifier que vos propres avis.');
        }

        $form = $this->createForm(AvisType::class, $avis, ['is_admin' => false]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $avis->setEstApprouve(false);
            $em->flush();
            $this->addFlash('success', 'Avis mis à jour (en attente de re-validation).');

            return $this->redirectToRoute('app_espace_client_avis');
        }

        return $this->render('front/espace_client/avis_edit.html.twig', [
            'form' => $form,
            'avis' => $avis,
        ]);
    }

    #[Route('/avis/{id}/supprimer', name: 'app_espace_client_avis_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function deleteAvis(Avis $avis, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete_client_avis_' . $avis->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('app_espace_client_avis');
        }

        if ($avis->getAuteur() !== $this->getUser()) {
            throw $this->createAccessDeniedException('Vous ne pouvez supprimer que vos propres avis.');
        }

        $em->remove($avis);
        $em->flush();
        $this->addFlash('success', 'Votre avis a été supprimé.');

        return $this->redirectToRoute('app_espace_client_avis');
    }
}
