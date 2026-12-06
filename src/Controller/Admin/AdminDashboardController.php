<?php

namespace App\Controller\Admin;

use App\Entity\Facture;
use App\Entity\RendezVous;
use App\Repository\AvisRepository;
use App\Repository\CategorieSoinRepository;
use App\Repository\FactureRepository;
use App\Repository\PraticienRepository;
use App\Repository\RendezVousRepository;
use App\Repository\ServiceRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
class AdminDashboardController extends AbstractController
{
    #[Route('', name: 'admin_dashboard')]
    public function index(
        UserRepository $userRepository,
        ServiceRepository $serviceRepository,
        CategorieSoinRepository $categorieRepository,
        PraticienRepository $praticienRepository,
        RendezVousRepository $rendezVousRepository,
        FactureRepository $factureRepository,
        AvisRepository $avisRepository,
    ): Response {
        $statutsCount = $rendezVousRepository->countByStatut();
        $topServices = $rendezVousRepository->getTopServices(5);

        return $this->render('admin/dashboard.html.twig', [
            'totalClients' => $userRepository->countClients(),
            'totalServices' => $serviceRepository->count([]),
            'totalCategories' => $categorieRepository->count([]),
            'totalPraticiens' => $praticienRepository->count([]),
            'totalRendezVous' => array_sum($statutsCount),
            'rdvEnAttente' => $statutsCount[RendezVous::STATUT_EN_ATTENTE] ?? 0,
            'revenuTotal' => $factureRepository->getTotalRevenuPaye(),
            'facturesImpayees' => $factureRepository->countByStatut(Facture::STATUT_IMPAYEE),
            'avisEnAttente' => $avisRepository->count(['estApprouve' => false]),
            'statutsCount' => $statutsCount,
            'topServices' => $topServices,
            'derniersRdv' => $rendezVousRepository->findBy([], ['createdAt' => 'DESC'], 6),
        ]);
    }
}
