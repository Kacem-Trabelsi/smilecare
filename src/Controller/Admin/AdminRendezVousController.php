<?php

namespace App\Controller\Admin;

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

#[Route('/admin/rendez-vous')]
#[IsGranted('ROLE_ADMIN')]
class AdminRendezVousController extends AbstractController
{
    #[Route('', name: 'admin_rdv_index', methods: ['GET'])]
    public function index(Request $request, RendezVousRepository $repository): Response
    {
        $statut = $request->query->getString('statut');
        $q = $request->query->getString('q');

        return $this->render('admin/rendez_vous/index.html.twig', [
            'rendezVousList' => $repository->findFiltered($statut !== '' ? $statut : null, $q !== '' ? $q : null),
            'statutActuel' => $statut,
            'search' => $q,
            'statuts' => RendezVous::STATUTS,
        ]);
    }

    #[Route('/nouveau', name: 'admin_rdv_new', methods: ['GET', 'POST'])]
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

            $this->addFlash('success', 'Rendez-vous créé avec succès.');

            return $this->redirectToRoute('admin_rdv_index');
        }

        return $this->render('admin/rendez_vous/form.html.twig', [
            'form' => $form,
            'rdv' => $rdv,
            'is_edit' => false,
        ]);
    }

    #[Route('/{id}/modifier', name: 'admin_rdv_edit', methods: ['GET', 'POST'])]
    public function edit(RendezVous $rdv, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(RendezVousAdminType::class, $rdv);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Rendez-vous mis à jour.');

            return $this->redirectToRoute('admin_rdv_index');
        }

        return $this->render('admin/rendez_vous/form.html.twig', [
            'form' => $form,
            'rdv' => $rdv,
            'is_edit' => true,
        ]);
    }

    #[Route('/{id}/statut/{statut}', name: 'admin_rdv_statut', methods: ['POST'])]
    public function changeStatut(RendezVous $rdv, string $statut, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('statut_rdv_' . $rdv->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('admin_rdv_index');
        }

        if (!in_array($statut, RendezVous::STATUTS, true)) {
            $this->addFlash('danger', 'Statut invalide.');

            return $this->redirectToRoute('admin_rdv_index');
        }

        $rdv->setStatut($statut);

        // Génère automatiquement une facture si le rendez-vous est confirmé ou terminé et n'en a pas encore
        if (in_array($statut, [RendezVous::STATUT_CONFIRME, RendezVous::STATUT_TERMINE], true) && $rdv->getFacture() === null) {
            $facture = new Facture();
            $facture->setRendezVous($rdv);
            $facture->setMontant($rdv->getPrixTotal());
            $em->persist($facture);
        }

        $em->flush();
        $this->addFlash('success', 'Statut du rendez-vous mis à jour.');

        return $this->redirectToRoute('admin_rdv_index');
    }

    #[Route('/{id}/supprimer', name: 'admin_rdv_delete', methods: ['POST'])]
    public function delete(RendezVous $rdv, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete_rdv_' . $rdv->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('admin_rdv_index');
        }

        $em->remove($rdv);
        $em->flush();
        $this->addFlash('success', 'Rendez-vous supprimé.');

        return $this->redirectToRoute('admin_rdv_index');
    }
}
