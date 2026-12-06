<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\ChangePasswordFormType;
use App\Form\ProfileFormType;
use App\Service\FileUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/profil')]
#[IsGranted('ROLE_USER')]
class ProfilController extends AbstractController
{
    #[Route('', name: 'app_profil', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        EntityManagerInterface $em,
        FileUploader $uploader,
        UserPasswordHasherInterface $passwordHasher,
    ): Response {
        /** @var User $user */
        $user = $this->getUser();

        $profileForm = $this->createForm(ProfileFormType::class, $user);
        $passwordForm = $this->createForm(ChangePasswordFormType::class);

        $profileForm->handleRequest($request);
        if ($profileForm->isSubmitted() && $profileForm->isValid()) {
            /** @var UploadedFile|null $photoFile */
            $photoFile = $profileForm->get('photoFile')->getData();
            if ($photoFile !== null) {
                $dir = (string) $this->getParameter('uploads_avatars_directory');
                $uploader->remove($user->getPhoto(), $dir);
                $user->setPhoto($uploader->upload($photoFile, $dir));
            }

            $em->flush();
            $this->addFlash('success', 'Votre profil et votre photo ont été mis à jour.');

            return $this->redirectToRoute('app_profil');
        }

        $passwordForm->handleRequest($request);
        if ($passwordForm->isSubmitted() && $passwordForm->isValid()) {
            $newPlain = (string) $passwordForm->get('newPassword')->getData();
            $user->setPassword($passwordHasher->hashPassword($user, $newPlain));
            $em->flush();

            $this->addFlash('success', 'Votre mot de passe a été modifié avec succès.');

            return $this->redirectToRoute('app_profil');
        }

        return $this->render('profil/index.html.twig', [
            'user' => $user,
            'profileForm' => $profileForm,
            'passwordForm' => $passwordForm,
        ]);
    }

    #[Route('/supprimer-photo', name: 'app_profil_remove_photo', methods: ['POST'])]
    public function removePhoto(Request $request, EntityManagerInterface $em, FileUploader $uploader): Response
    {
        if (!$this->isCsrfTokenValid('remove_avatar', $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('app_profil');
        }

        /** @var User $user */
        $user = $this->getUser();
        $uploader->remove($user->getPhoto(), (string) $this->getParameter('uploads_avatars_directory'));
        $user->setPhoto(null);
        $em->flush();

        $this->addFlash('info', 'Votre photo de profil a été supprimée.');

        return $this->redirectToRoute('app_profil');
    }
}
