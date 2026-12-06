<?php

namespace App\Controller\Secretaire;

use App\Entity\Facture;
use App\Entity\RendezVous;
use App\Form\RendezVousAdminType;
use App\Repository\RendezVousRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/secretaire/rendez-vous')]
#[IsGranted('ROLE_SECRETAIRE')]
class SecretaireRendezVousController extends AbstractController
{
    #[Route('', name: 'secretaire_rdv_index', methods: ['GET'])]
    public function index(Request $request, RendezVousRepository $repository): Response
    {
        $statut = $request->query->getString('statut');
        $q = $request->query->getString('q');

        return $this->render('secretaire/rendez_vous/index.html.twig', [
            'rendezVousList' => $repository->findFiltered($statut !== '' ? $statut : null, $q !== '' ? $q : null),
            'statutActuel' => $statut,
            'search' => $q,
            'statuts' => RendezVous::STATUTS,
        ]);
    }

    #[Route('/nouveau', name: 'secretaire_rdv_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $rdv = new RendezVous();
        $form = $this->createForm(RendezVousAdminType::class, $rdv);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ((float) $rdv->getPrixTotal() <= 0 && $rdv->getService() !== null) {
                $rdv->setPrixTotal((string) $rdv->getService()->getTarif());
            }

            $em->persist($rdv);
            $em->flush();

            $this->addFlash('success', 'Rendez-vous enregistré pour le patient.');

            return $this->redirectToRoute('secretaire_rdv_index');
        }

        return $this->render('secretaire/rendez_vous/form.html.twig', [
            'form' => $form,
            'rdv' => $rdv,
            'is_edit' => false,
        ]);
    }

    #[Route('/{id}/modifier', name: 'secretaire_rdv_edit', methods: ['GET', 'POST'])]
    public function edit(RendezVous $rdv, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(RendezVousAdminType::class, $rdv);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Rendez-vous mis à jour.');

            return $this->redirectToRoute('secretaire_rdv_index');
        }

        return $this->render('secretaire/rendez_vous/form.html.twig', [
            'form' => $form,
            'rdv' => $rdv,
            'is_edit' => true,
        ]);
    }

    #[Route('/{id}/statut/{statut}', name: 'secretaire_rdv_statut', methods: ['POST'])]
    public function changeStatut(RendezVous $rdv, string $statut, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('sec_statut_rdv_' . $rdv->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('secretaire_rdv_index');
        }

        if (!in_array($statut, RendezVous::STATUTS, true)) {
            $this->addFlash('danger', 'Statut invalide.');

            return $this->redirectToRoute('secretaire_rdv_index');
        }

        $rdv->setStatut($statut);

        if (in_array($statut, [RendezVous::STATUT_CONFIRME, RendezVous::STATUT_TERMINE], true) && $rdv->getFacture() === null) {
            $facture = new Facture();
            $facture->setRendezVous($rdv);
            $facture->setMontant($rdv->getPrixTotal());
            $em->persist($facture);
        }

        $em->flush();
        $this->addFlash('success', 'Statut du rendez-vous mis à jour.');

        return $this->redirectToRoute('secretaire_rdv_index');
    }
}
