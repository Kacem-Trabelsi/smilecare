<?php

namespace App\Controller\Admin;

use App\Entity\Praticien;
use App\Form\PraticienType;
use App\Repository\PraticienRepository;
use App\Service\FileUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/praticiens')]
#[IsGranted('ROLE_ADMIN')]
class AdminPraticienController extends AbstractController
{
    #[Route('', name: 'admin_praticien_index', methods: ['GET'])]
    public function index(PraticienRepository $repository): Response
    {
        return $this->render('admin/praticien/index.html.twig', [
            'praticiens' => $repository->findBy([], ['nom' => 'ASC']),
        ]);
    }

    #[Route('/nouveau', name: 'admin_praticien_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em, FileUploader $uploader): Response
    {
        $praticien = new Praticien();
        $form = $this->createForm(PraticienType::class, $praticien);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile|null $photoFile */
            $photoFile = $form->get('photoFile')->getData();
            if ($photoFile !== null) {
                $praticien->setPhoto(
                    $uploader->upload($photoFile, (string) $this->getParameter('uploads_praticiens_directory'))
                );
            }

            $em->persist($praticien);
            $em->flush();

            $this->addFlash('success', 'Praticien ajouté avec succès.');

            return $this->redirectToRoute('admin_praticien_index');
        }

        return $this->render('admin/praticien/form.html.twig', [
            'form' => $form,
            'praticien' => $praticien,
            'is_edit' => false,
        ]);
    }

    #[Route('/{id}/modifier', name: 'admin_praticien_edit', methods: ['GET', 'POST'])]
    public function edit(Praticien $praticien, Request $request, EntityManagerInterface $em, FileUploader $uploader): Response
    {
        $form = $this->createForm(PraticienType::class, $praticien);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile|null $photoFile */
            $photoFile = $form->get('photoFile')->getData();
            if ($photoFile !== null) {
                $dir = (string) $this->getParameter('uploads_praticiens_directory');
                $uploader->remove($praticien->getPhoto(), $dir);
                $praticien->setPhoto($uploader->upload($photoFile, $dir));
            }

            $em->flush();
            $this->addFlash('success', 'Praticien mis à jour.');

            return $this->redirectToRoute('admin_praticien_index');
        }

        return $this->render('admin/praticien/form.html.twig', [
            'form' => $form,
            'praticien' => $praticien,
            'is_edit' => true,
        ]);
    }

    #[Route('/{id}/supprimer', name: 'admin_praticien_delete', methods: ['POST'])]
    public function delete(Praticien $praticien, Request $request, EntityManagerInterface $em, FileUploader $uploader): Response
    {
        if (!$this->isCsrfTokenValid('delete_praticien_' . $praticien->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('admin_praticien_index');
        }

        $uploader->remove($praticien->getPhoto(), (string) $this->getParameter('uploads_praticiens_directory'));
        $em->remove($praticien);
        $em->flush();

        $this->addFlash('success', 'Praticien supprimé.');

        return $this->redirectToRoute('admin_praticien_index');
    }
}
