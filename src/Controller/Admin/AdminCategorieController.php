<?php

namespace App\Controller\Admin;

use App\Entity\CategorieSoin;
use App\Form\CategorieSoinType;
use App\Repository\CategorieSoinRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\AsciiSlugger;

#[Route('/admin/categories')]
#[IsGranted('ROLE_ADMIN')]
class AdminCategorieController extends AbstractController
{
    #[Route('', name: 'admin_categorie_index', methods: ['GET'])]
    public function index(CategorieSoinRepository $repository): Response
    {
        return $this->render('admin/categorie/index.html.twig', [
            'categories' => $repository->findBy([], ['nom' => 'ASC']),
        ]);
    }

    #[Route('/nouvelle', name: 'admin_categorie_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $categorie = new CategorieSoin();
        $form = $this->createForm(CategorieSoinType::class, $categorie);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->ensureSlug($categorie);
            $em->persist($categorie);
            $em->flush();

            $this->addFlash('success', 'Catégorie créée avec succès.');

            return $this->redirectToRoute('admin_categorie_index');
        }

        return $this->render('admin/categorie/form.html.twig', [
            'form' => $form,
            'categorie' => $categorie,
            'is_edit' => false,
        ]);
    }

    #[Route('/{id}/modifier', name: 'admin_categorie_edit', methods: ['GET', 'POST'])]
    public function edit(CategorieSoin $categorie, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(CategorieSoinType::class, $categorie);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->ensureSlug($categorie);
            $em->flush();

            $this->addFlash('success', 'Catégorie mise à jour.');

            return $this->redirectToRoute('admin_categorie_index');
        }

        return $this->render('admin/categorie/form.html.twig', [
            'form' => $form,
            'categorie' => $categorie,
            'is_edit' => true,
        ]);
    }

    #[Route('/{id}/supprimer', name: 'admin_categorie_delete', methods: ['POST'])]
    public function delete(CategorieSoin $categorie, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete_categorie_' . $categorie->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('admin_categorie_index');
        }

        if ($categorie->getServices()->count() > 0) {
            $this->addFlash('warning', 'Impossible de supprimer cette catégorie car des soins y sont encore rattachés.');

            return $this->redirectToRoute('admin_categorie_index');
        }

        $em->remove($categorie);
        $em->flush();
        $this->addFlash('success', 'Catégorie supprimée.');

        return $this->redirectToRoute('admin_categorie_index');
    }

    private function ensureSlug(CategorieSoin $categorie): void
    {
        $slugger = new AsciiSlugger('fr');
        $raw = $categorie->getSlug() ?: (string) $categorie->getNom();
        $categorie->setSlug((string) $slugger->slug($raw)->lower());
    }
}
