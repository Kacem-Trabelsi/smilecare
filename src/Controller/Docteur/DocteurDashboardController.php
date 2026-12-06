<?php

namespace App\Controller\Docteur;

use App\Entity\Facture;
use App\Entity\RendezVous;
use App\Entity\User;
use App\Repository\PraticienRepository;
use App\Repository\RendezVousRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/docteur')]
#[IsGranted('ROLE_DOCTEUR')]
class DocteurDashboardController extends AbstractController
{
    #[Route('', name: 'docteur_dashboard', methods: ['GET'])]
    public function index(
        PraticienRepository $praticienRepository,
        RendezVousRepository $rendezVousRepository,
    ): Response {
        /** @var User $user */
        $user = $this->getUser();
        $praticien = $praticienRepository->findOneBy(['compteUtilisateur' => $user]);

        $rdvs = $praticien !== null
            ? $rendezVousRepository->findBy(['praticien' => $praticien], ['dateHeure' => 'DESC'])
            : [];

        $aVenir = array_filter(
            $rdvs,
            fn (RendezVous $r) => in_array($r->getStatut(), [RendezVous::STATUT_EN_ATTENTE, RendezVous::STATUT_CONFIRME], true)
        );
        $termines = array_filter($rdvs, fn (RendezVous $r) => $r->getStatut() === RendezVous::STATUT_TERMINE);

        return $this->render('docteur/dashboard.html.twig', [
            'praticien' => $praticien,
            'rendezVousList' => $rdvs,
            'countAVenir' => count($aVenir),
            'countTermines' => count($termines),
        ]);
    }

    #[Route('/rendez-vous/{id}/terminer', name: 'docteur_rdv_terminer', methods: ['POST'])]
    public function terminer(
        RendezVous $rdv,
        Request $request,
        PraticienRepository $praticienRepository,
        EntityManagerInterface $em,
    ): Response {
        if (!$this->isCsrfTokenValid('doc_terminer_' . $rdv->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('docteur_dashboard');
        }

        /** @var User $user */
        $user = $this->getUser();
        $praticien = $praticienRepository->findOneBy(['compteUtilisateur' => $user]);

        if (!$this->isGranted('ROLE_ADMIN') && ($praticien === null || $rdv->getPraticien() !== $praticien)) {
            throw $this->createAccessDeniedException('Ce rendez-vous ne vous est pas assigné.');
        }

        $rdv->setStatut(RendezVous::STATUT_TERMINE);
        if ($rdv->getFacture() === null) {
            $facture = new Facture();
            $facture->setRendezVous($rdv);
            $facture->setMontant($rdv->getPrixTotal());
            $em->persist($facture);
        }

        $em->flush();
        $this->addFlash('success', 'Consultation marquée comme terminée.');

        return $this->redirectToRoute('docteur_dashboard');
    }
}
