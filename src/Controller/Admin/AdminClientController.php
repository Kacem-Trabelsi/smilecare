<?php

namespace App\Controller\Admin;

use App\Entity\User;
use App\Form\UserAdminType;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/clients')]
#[IsGranted('ROLE_ADMIN')]
class AdminClientController extends AbstractController
{
    #[Route('', name: 'admin_client_index', methods: ['GET'])]
    public function index(Request $request, UserRepository $repository): Response
    {
        $q = $request->query->getString('q');
        $role = $request->query->getString('role');

        return $this->render('admin/client/index.html.twig', [
            'clients' => $repository->searchClientsAndSecretaires($q !== '' ? $q : null, $role !== '' ? $role : null),
            'search' => $q,
            'roleFilter' => $role,
        ]);
    }

    #[Route('/nouveau', name: 'admin_client_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        UserPasswordHasherInterface $hasher,
        EntityManagerInterface $em,
    ): Response {
        $client = new User();
        $form = $this->createForm(UserAdminType::class, $client, ['is_edit' => false, 'current_role' => 'ROLE_USER']);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $selectedRole = $form->get('roleType')->getData();
            $role = in_array($selectedRole, ['ROLE_SECRETAIRE', 'ROLE_DOCTEUR'], true) ? $selectedRole : 'ROLE_USER';
            $client->setRoles([$role]);
            $plain = (string) $form->get('plainPassword')->getData();
            $client->setPassword($hasher->hashPassword($client, $plain));

            $em->persist($client);
            $em->flush();

            $this->addFlash('success', 'Compte utilisateur créé avec succès.');

            return $this->redirectToRoute('admin_client_index');
        }

        return $this->render('admin/client/form.html.twig', [
            'form' => $form,
            'client' => $client,
            'is_edit' => false,
        ]);
    }

    #[Route('/{id}/modifier', name: 'admin_client_edit', methods: ['GET', 'POST'])]
    public function edit(
        User $client,
        Request $request,
        UserPasswordHasherInterface $hasher,
        EntityManagerInterface $em,
    ): Response {
        $currentRole = 'ROLE_USER';
        if (in_array('ROLE_SECRETAIRE', $client->getRoles(), true)) {
            $currentRole = 'ROLE_SECRETAIRE';
        } elseif (in_array('ROLE_DOCTEUR', $client->getRoles(), true)) {
            $currentRole = 'ROLE_DOCTEUR';
        }
        $form = $this->createForm(UserAdminType::class, $client, ['is_edit' => true, 'current_role' => $currentRole]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (!in_array('ROLE_ADMIN', $client->getRoles(), true)) {
                $selectedRole = $form->get('roleType')->getData();
                $role = in_array($selectedRole, ['ROLE_SECRETAIRE', 'ROLE_DOCTEUR'], true) ? $selectedRole : 'ROLE_USER';
                $client->setRoles([$role]);
            }
            $plain = $form->get('plainPassword')->getData();
            if ($plain !== null && $plain !== '') {
                $client->setPassword($hasher->hashPassword($client, (string) $plain));
            }
            $em->flush();
            $this->addFlash('success', 'Compte mis à jour.');

            return $this->redirectToRoute('admin_client_index');
        }

        return $this->render('admin/client/form.html.twig', [
            'form' => $form,
            'client' => $client,
            'is_edit' => true,
        ]);
    }

    #[Route('/{id}/toggle-actif', name: 'admin_client_toggle', methods: ['POST'])]
    public function toggleActive(User $client, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('toggle_client_' . $client->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('admin_client_index');
        }

        $client->setIsActive(!$client->isActive());
        $em->flush();

        $this->addFlash('success', $client->isActive() ? 'Compte client activé.' : 'Compte client désactivé.');

        return $this->redirectToRoute('admin_client_index');
    }

    #[Route('/{id}/supprimer', name: 'admin_client_delete', methods: ['POST'])]
    public function delete(User $client, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete_client_' . $client->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('admin_client_index');
        }

        if (in_array('ROLE_ADMIN', $client->getRoles(), true)) {
            $this->addFlash('danger', 'Impossible de supprimer un compte administrateur.');

            return $this->redirectToRoute('admin_client_index');
        }

        $em->remove($client);
        $em->flush();
        $this->addFlash('success', 'Client supprimé.');

        return $this->redirectToRoute('admin_client_index');
    }
}
