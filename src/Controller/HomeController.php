<?php

namespace App\Controller;

use App\Repository\AvisRepository;
use App\Repository\CategorieSoinRepository;
use App\Repository\PraticienRepository;
use App\Repository\ServiceRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(
        CategorieSoinRepository $categorieRepository,
        ServiceRepository $serviceRepository,
        PraticienRepository $praticienRepository,
        AvisRepository $avisRepository,
    ): Response {
        return $this->render('front/home.html.twig', [
            'categories' => $categorieRepository->findBy([], ['nom' => 'ASC']),
            'services' => $serviceRepository->findBy(['isDisponible' => true], ['createdAt' => 'DESC'], 6),
            'praticiens' => $praticienRepository->findDisponibles(),
            'avisList' => $avisRepository->findApprouves(4),
        ]);
    }

    #[Route('/equipe', name: 'app_equipe', methods: ['GET'])]
    public function equipe(PraticienRepository $praticienRepository): Response
    {
        return $this->render('front/equipe.html.twig', [
            'praticiens' => $praticienRepository->findDisponibles(),
        ]);
    }
}
