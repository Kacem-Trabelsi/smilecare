<?php

namespace App\Controller;

use App\Entity\Praticien;
use App\Entity\RendezVous;
use App\Entity\Service;
use App\Entity\User;
use App\Repository\PraticienRepository;
use App\Service\PanierService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/panier')]
class PanierController extends AbstractController
{
    #[Route('', name: 'app_panier_index', methods: ['GET'])]
    public function index(PanierService $panier, PraticienRepository $praticienRepository): Response
    {
        return $this->render('front/panier/index.html.twig', [
            'items' => $panier->getItems(),
            'total' => $panier->getTotal(),
            'praticiens' => $praticienRepository->findDisponibles(),
        ]);
    }

    #[Route('/ajouter/{id}', name: 'app_panier_add', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function add(Service $service, Request $request, PanierService $panier): Response
    {
        if (!$this->isCsrfTokenValid('panier_add_' . $service->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('app_services');
        }

        if (!$service->isDisponible()) {
            $this->addFlash('warning', 'Ce soin n\'est actuellement pas disponible.');

            return $this->redirectToRoute('app_services');
        }

        $panier->add((int) $service->getId());
        $this->addFlash('success', sprintf('"%s" a été ajouté à votre panier de soins.', $service->getTitre()));

        return $this->redirectToRoute('app_panier_index');
    }

    #[Route('/diminuer/{id}', name: 'app_panier_decrement', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function decrement(Service $service, Request $request, PanierService $panier): Response
    {
        if ($this->isCsrfTokenValid('panier_dec_' . $service->getId(), $request->getPayload()->getString('_token'))) {
            $panier->decrement((int) $service->getId());
        }

        return $this->redirectToRoute('app_panier_index');
    }

    #[Route('/retirer/{id}', name: 'app_panier_remove', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function remove(Service $service, Request $request, PanierService $panier): Response
    {
        if ($this->isCsrfTokenValid('panier_rem_' . $service->getId(), $request->getPayload()->getString('_token'))) {
            $panier->remove((int) $service->getId());
            $this->addFlash('info', 'Soin retiré du panier.');
        }

        return $this->redirectToRoute('app_panier_index');
    }

    #[Route('/vider', name: 'app_panier_clear', methods: ['POST'])]
    public function clear(Request $request, PanierService $panier): Response
    {
        if ($this->isCsrfTokenValid('panier_clear', $request->getPayload()->getString('_token'))) {
            $panier->clear();
            $this->addFlash('info', 'Le panier a été vidé.');
        }

        return $this->redirectToRoute('app_panier_index');
    }

    #[Route('/confirmer', name: 'app_panier_checkout', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function checkout(
        Request $request,
        PanierService $panier,
        PraticienRepository $praticienRepository,
        EntityManagerInterface $em,
    ): Response {
        if (!$this->isCsrfTokenValid('panier_checkout', $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('app_panier_index');
        }

        $items = $panier->getItems();
        if ($items === []) {
            $this->addFlash('warning', 'Votre panier de soins est vide.');

            return $this->redirectToRoute('app_services');
        }

        $dateStr = $request->getPayload()->getString('date_heure');
        try {
            $dateHeure = new \DateTimeImmutable($dateStr);
        } catch (\Exception) {
            $this->addFlash('danger', 'Veuillez saisir une date et une heure valides.');

            return $this->redirectToRoute('app_panier_index');
        }

        if ($dateHeure <= new \DateTimeImmutable()) {
            $this->addFlash('danger', 'La date du rendez-vous doit être dans le futur.');

            return $this->redirectToRoute('app_panier_index');
        }

        $praticienId = $request->getPayload()->getInt('praticien_id', 0);
        $praticien = $praticienId > 0 ? $praticienRepository->find($praticienId) : null;
        if ($praticien instanceof Praticien && !$praticien->isDisponible()) {
            $praticien = null;
        }

        $notes = trim($request->getPayload()->getString('notes_patient'));
        /** @var User $user */
        $user = $this->getUser();

        $cursor = $dateHeure;
        foreach ($items as $item) {
            $service = $item['service'];
            for ($i = 0; $i < $item['quantite']; ++$i) {
                $rdv = new RendezVous();
                $rdv->setClient($user);
                $rdv->setService($service);
                $rdv->setPraticien($praticien);
                $rdv->setDateHeure($cursor);
                $rdv->setPrixTotal((string) $service->getTarif());
                $rdv->setStatut(RendezVous::STATUT_EN_ATTENTE);
                if ($notes !== '') {
                    $rdv->setNotesPatient($notes);
                }

                $em->persist($rdv);
                $cursor = $cursor->modify('+' . ($service->getDureeMinutes() ?? 30) . ' minutes');
            }
        }

        $em->flush();
        $panier->clear();

        $this->addFlash('success', 'Vos rendez-vous ont été enregistrés avec succès !');

        return $this->redirectToRoute('app_espace_client_rdv');
    }
}
