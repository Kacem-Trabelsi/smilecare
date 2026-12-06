<?php

namespace App\Controller;

use App\Entity\Avis;
use App\Entity\RendezVous;
use App\Entity\Service;
use App\Entity\User;
use App\Form\AvisType;
use App\Form\RendezVousClientType;
use App\Repository\AvisRepository;
use App\Repository\CategorieSoinRepository;
use App\Repository\ServiceRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/soins')]
class ServiceController extends AbstractController
{
    #[Route('', name: 'app_services', methods: ['GET'])]
    public function index(
        Request $request,
        ServiceRepository $serviceRepository,
        CategorieSoinRepository $categorieRepository,
    ): Response {
        $keyword = $request->query->getString('q');
        $categorieId = $request->query->getInt('categorie', 0);
        $maxTarifRaw = $request->query->get('max_tarif');
        $maxTarif = is_numeric($maxTarifRaw) && (float) $maxTarifRaw > 0 ? (float) $maxTarifRaw : null;

        $services = $serviceRepository->searchAndFilter(
            $keyword !== '' ? $keyword : null,
            $categorieId > 0 ? $categorieId : null,
            $maxTarif,
            true
        );

        return $this->render('front/services/index.html.twig', [
            'services' => $services,
            'categories' => $categorieRepository->findBy([], ['nom' => 'ASC']),
            'filters' => [
                'q' => $keyword,
                'categorie' => $categorieId,
                'max_tarif' => $maxTarif,
            ],
        ]);
    }

    #[Route('/{id}', name: 'app_service_show', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function show(
        Service $service,
        Request $request,
        EntityManagerInterface $em,
        AvisRepository $avisRepository,
    ): Response {
        if (!$service->isDisponible() && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createNotFoundException('Ce soin n\'est plus disponible.');
        }

        $rdv = new RendezVous();
        $rdv->setService($service);
        $rdv->setPrixTotal((string) $service->getTarif());
        if ($this->getUser() instanceof User) {
            $rdv->setClient($this->getUser());
        }

        $rdvForm = $this->createForm(RendezVousClientType::class, $rdv);
        $rdvForm->handleRequest($request);

        if ($rdvForm->isSubmitted()) {
            $user = $this->getUser();
            if (!$user instanceof User) {
                $this->addFlash('warning', 'Veuillez vous connecter pour confirmer votre rendez-vous.');

                return $this->redirectToRoute('app_login');
            }

            if ($rdvForm->isValid()) {
                $rdv->setClient($user);
                $rdv->setService($service);
                $rdv->setPrixTotal((string) $service->getTarif());
                $rdv->setStatut(RendezVous::STATUT_EN_ATTENTE);

                $em->persist($rdv);
                $em->flush();

                $this->addFlash('success', 'Votre demande de rendez-vous (' . $rdv->getReference() . ') a été enregistrée.');

                return $this->redirectToRoute('app_espace_client_rdv');
            }

            $this->addFlash('danger', 'Veuillez corriger les erreurs dans le formulaire de réservation.');
        }

        $avisForm = $this->createForm(AvisType::class, new Avis(), ['is_admin' => false]);
        $avisApprouves = $avisRepository->findBy(
            ['service' => $service, 'estApprouve' => true],
            ['createdAt' => 'DESC']
        );

        return $this->render('front/services/show.html.twig', [
            'service' => $service,
            'rdvForm' => $rdvForm,
            'avisForm' => $avisForm,
            'avisList' => $avisApprouves,
        ]);
    }

    #[Route('/{id}/avis', name: 'app_service_avis', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function addAvis(Service $service, Request $request, EntityManagerInterface $em): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $avis = new Avis();
        $form = $this->createForm(AvisType::class, $avis, ['is_admin' => false]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $avis->setAuteur($user);
            $avis->setService($service);
            $avis->setEstApprouve(false);

            $em->persist($avis);
            $em->flush();

            $this->addFlash('success', 'Merci pour votre avis ! Il sera publié après modération par le cabinet.');
        } else {
            $this->addFlash('danger', 'Veuillez vérifier votre avis (note entre 1 et 5 et commentaire de 5 caractères minimum).');
        }

        return $this->redirectToRoute('app_service_show', ['id' => $service->getId()]);
    }
}
