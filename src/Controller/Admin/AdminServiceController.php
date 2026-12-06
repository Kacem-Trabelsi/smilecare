<?php

namespace App\Controller\Admin;

use App\Entity\Service;
use App\Form\ServiceType;
use App\Repository\ServiceRepository;
use App\Service\FileUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/services')]
#[IsGranted('ROLE_ADMIN')]
class AdminServiceController extends AbstractController
{
    #[Route('', name: 'admin_service_index', methods: ['GET'])]
    public function index(ServiceRepository $repository): Response
    {
        return $this->render('admin/service/index.html.twig', [
            'services' => $repository->findBy([], ['createdAt' => 'DESC']),
        ]);
    }

    #[Route('/nouveau', name: 'admin_service_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em, FileUploader $uploader): Response
    {
        $service = new Service();
        $form = $this->createForm(ServiceType::class, $service, ['is_edit' => false]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile|null $imageFile */
            $imageFile = $form->get('imageFile')->getData();
            if ($imageFile !== null) {
                $fileName = $uploader->upload($imageFile, (string) $this->getParameter('uploads_services_directory'));
                $service->setImage($fileName);
            }

            $em->persist($service);
            $em->flush();

            $this->addFlash('success', 'Soin dentaire ajouté avec succès.');

            return $this->redirectToRoute('admin_service_index');
        }

        return $this->render('admin/service/form.html.twig', [
            'form' => $form,
            'service' => $service,
            'is_edit' => false,
        ]);
    }

    #[Route('/{id}/modifier', name: 'admin_service_edit', methods: ['GET', 'POST'])]
    public function edit(Service $service, Request $request, EntityManagerInterface $em, FileUploader $uploader): Response
    {
        $form = $this->createForm(ServiceType::class, $service, ['is_edit' => true]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile|null $imageFile */
            $imageFile = $form->get('imageFile')->getData();
            if ($imageFile !== null) {
                $dir = (string) $this->getParameter('uploads_services_directory');
                $uploader->remove($service->getImage(), $dir);
                $service->setImage($uploader->upload($imageFile, $dir));
            }

            $em->flush();
            $this->addFlash('success', 'Soin dentaire mis à jour.');

            return $this->redirectToRoute('admin_service_index');
        }

        return $this->render('admin/service/form.html.twig', [
            'form' => $form,
            'service' => $service,
            'is_edit' => true,
        ]);
    }

    #[Route('/{id}/supprimer', name: 'admin_service_delete', methods: ['POST'])]
    public function delete(Service $service, Request $request, EntityManagerInterface $em, FileUploader $uploader): Response
    {
        if (!$this->isCsrfTokenValid('delete_service_' . $service->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('admin_service_index');
        }

        if ($service->getRendezVous()->count() > 0) {
            $this->addFlash('warning', 'Ce soin est lié à des rendez-vous existants. Désactivez-le plutôt que de le supprimer.');

            return $this->redirectToRoute('admin_service_index');
        }

        $uploader->remove($service->getImage(), (string) $this->getParameter('uploads_services_directory'));
        $em->remove($service);
        $em->flush();

        $this->addFlash('success', 'Soin supprimé avec succès.');

        return $this->redirectToRoute('admin_service_index');
    }
}
