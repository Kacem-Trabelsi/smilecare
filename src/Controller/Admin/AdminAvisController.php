<?php

namespace App\Controller\Admin;

use App\Entity\Avis;
use App\Form\AvisType;
use App\Repository\AvisRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/avis')]
#[IsGranted('ROLE_ADMIN')]
class AdminAvisController extends AbstractController
{
    #[Route('', name: 'admin_avis_index', methods: ['GET'])]
    public function index(AvisRepository $repository): Response
    {
        return $this->render('admin/avis/index.html.twig', [
            'avisList' => $repository->findBy([], ['createdAt' => 'DESC']),
        ]);
    }

    #[Route('/{id}/modifier', name: 'admin_avis_edit', methods: ['GET', 'POST'])]
    public function edit(Avis $avis, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(AvisType::class, $avis, ['is_admin' => true]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Avis mis à jour.');

            return $this->redirectToRoute('admin_avis_index');
        }

        return $this->render('admin/avis/form.html.twig', [
            'form' => $form,
            'avis' => $avis,
        ]);
    }

    #[Route('/{id}/approuver', name: 'admin_avis_toggle', methods: ['POST'])]
    public function toggleApprove(Avis $avis, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('toggle_avis_' . $avis->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('admin_avis_index');
        }

        $avis->setEstApprouve(!$avis->isEstApprouve());
        $em->flush();
        $this->addFlash('success', $avis->isEstApprouve() ? 'Avis approuvé et publié.' : 'Avis masqué.');

        return $this->redirectToRoute('admin_avis_index');
    }

    #[Route('/{id}/supprimer', name: 'admin_avis_delete', methods: ['POST'])]
    public function delete(Avis $avis, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete_avis_' . $avis->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('admin_avis_index');
        }

        $em->remove($avis);
        $em->flush();
        $this->addFlash('success', 'Avis supprimé.');

        return $this->redirectToRoute('admin_avis_index');
    }
}
