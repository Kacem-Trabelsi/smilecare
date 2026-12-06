<?php

namespace App\Controller\Secretaire;

use App\Entity\Facture;
use App\Form\FactureType;
use App\Repository\FactureRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/secretaire/factures')]
#[IsGranted('ROLE_SECRETAIRE')]
class SecretaireFactureController extends AbstractController
{
    #[Route('', name: 'secretaire_facture_index', methods: ['GET'])]
    public function index(FactureRepository $repository): Response
    {
        return $this->render('secretaire/facture/index.html.twig', [
            'factures' => $repository->findBy([], ['dateEmission' => 'DESC']),
            'modesPaiement' => Facture::MODES_PAIEMENT,
        ]);
    }

    #[Route('/nouvelle', name: 'secretaire_facture_new', methods: ['GET', 'POST'])]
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

            return $this->redirectToRoute('secretaire_facture_index');
        }

        return $this->render('secretaire/facture/form.html.twig', [
            'form' => $form,
            'facture' => $facture,
        ]);
    }

    #[Route('/{id}/encaisser', name: 'secretaire_facture_pay', methods: ['POST'])]
    public function encaisser(Facture $facture, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('sec_pay_facture_' . $facture->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('secretaire_facture_index');
        }

        $mode = $request->getPayload()->getString('mode_paiement', 'especes');
        if (!in_array($mode, Facture::MODES_PAIEMENT, true)) {
            $mode = 'especes';
        }

        $facture->setStatut(Facture::STATUT_PAYEE);
        $facture->setModePaiement($mode);
        $facture->setDatePaiement(new \DateTimeImmutable());
        $em->flush();

        $this->addFlash('success', 'Facture ' . $facture->getNumero() . ' encaissée.');

        return $this->redirectToRoute('secretaire_facture_index');
    }
}
