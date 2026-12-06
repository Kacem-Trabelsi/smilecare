<?php

namespace App\Controller\Secretaire;

use App\Entity\Facture;
use App\Entity\RendezVous;
use App\Repository\FactureRepository;
use App\Repository\PraticienRepository;
use App\Repository\RendezVousRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/secretaire')]
#[IsGranted('ROLE_SECRETAIRE')]
class SecretaireDashboardController extends AbstractController
{
    #[Route('', name: 'secretaire_dashboard', methods: ['GET'])]
    public function index(
        RendezVousRepository $rendezVousRepository,
        FactureRepository $factureRepository,
        UserRepository $userRepository,
        PraticienRepository $praticienRepository,
    ): Response {
        $statutsCount = $rendezVousRepository->countByStatut();

        return $this->render('secretaire/dashboard.html.twig', [
            'rdvAujourdhui' => $rendezVousRepository->findToday(),
            'rdvEnAttente' => $statutsCount[RendezVous::STATUT_EN_ATTENTE] ?? 0,
            'rdvConfirmes' => $statutsCount[RendezVous::STATUT_CONFIRME] ?? 0,
            'facturesImpayees' => $factureRepository->countByStatut(Facture::STATUT_IMPAYEE),
            'totalPatients' => $userRepository->countClients(),
            'patientsEnAttente' => $userRepository->searchPatients(null, 'pending'),
            'praticiensDisponibles' => $praticienRepository->findDisponibles(),
            'derniersRdv' => $rendezVousRepository->findFiltered(RendezVous::STATUT_EN_ATTENTE, null),
        ]);
    }
}
