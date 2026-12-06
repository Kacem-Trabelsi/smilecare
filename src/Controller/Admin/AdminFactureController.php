<?php

namespace App\Controller\Admin;

use App\Entity\Facture;
use App\Form\FactureType;
use App\Repository\FactureRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/factures')]
#[IsGranted('ROLE_ADMIN')]
class AdminFactureController extends AbstractController
{
    #[Route('', name: 'admin_facture_index', methods: ['GET'])]
    public function index(FactureRepository $repository): Response
    {
        return $this->render('admin/facture/index.html.twig', [
            'factures' => $repository->findBy([], ['dateEmission' => 'DESC']),
        ]);
    }

    #[Route('/nouvelle', name: 'admin_facture_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $facture = new Facture();
        $form = $this->createForm(FactureType::class, $facture, ['is_edit' => false]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($facture->getStatut() === Facture::STATUT_PAYEE && $facture->getDatePaiement() === null) {
                $facture->setDatePaiement(new \DateTimeImmutable());
            }
            $em->persist($facture);
            $em->flush();

            $this->addFlash('success', 'Facture créée avec succès.');

            return $this->redirectToRoute('admin_facture_index');
        }

        return $this->render('admin/facture/form.html.twig', [
            'form' => $form,
            'facture' => $facture,
            'is_edit' => false,
        ]);
    }

    #[Route('/{id}/modifier', name: 'admin_facture_edit', methods: ['GET', 'POST'])]
    public function edit(Facture $facture, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(FactureType::class, $facture, ['is_edit' => true]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($facture->getStatut() === Facture::STATUT_PAYEE && $facture->getDatePaiement() === null) {
                $facture->setDatePaiement(new \DateTimeImmutable());
            }
            $em->flush();

            $this->addFlash('success', 'Facture mise à jour.');

            return $this->redirectToRoute('admin_facture_index');
        }

        return $this->render('admin/facture/form.html.twig', [
            'form' => $form,
            'facture' => $facture,
            'is_edit' => true,
        ]);
    }

    #[Route('/{id}/payer', name: 'admin_facture_pay', methods: ['POST'])]
    public function markPaid(Facture $facture, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('pay_facture_' . $facture->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('admin_facture_index');
        }

        $facture->setStatut(Facture::STATUT_PAYEE);
        $facture->setDatePaiement(new \DateTimeImmutable());
        if ($facture->getModePaiement() === null) {
            $facture->setModePaiement('carte');
        }

        $em->flush();
        $this->addFlash('success', 'Facture marquée comme payée.');

        return $this->redirectToRoute('admin_facture_index');
    }

    #[Route('/{id}/supprimer', name: 'admin_facture_delete', methods: ['POST'])]
    public function delete(Facture $facture, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete_facture_' . $facture->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('admin_facture_index');
        }

        $em->remove($facture);
        $em->flush();
        $this->addFlash('success', 'Facture supprimée.');

        return $this->redirectToRoute('admin_facture_index');
    }
}
