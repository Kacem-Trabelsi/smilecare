<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationFormType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

class RegistrationController extends AbstractController
{
    #[Route('/inscription', name: 'app_register')]
    public function register(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager,
    ): Response {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_home');
        }

        $user = new User();
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $plainPassword = (string) $form->get('plainPassword')->getData();
            $user->setPassword($passwordHasher->hashPassword($user, $plainPassword));

            $selectedRole = $form->get('roleType')->getData();
            $role = in_array($selectedRole, ['ROLE_SECRETAIRE', 'ROLE_DOCTEUR'], true) ? $selectedRole : 'ROLE_USER';
            $user->setRoles([$role]);
            // Tout nouveau compte doit être validé avant la première connexion
            $user->setIsActive(false);

            $entityManager->persist($user);
            $entityManager->flush();

            $message = $role === 'ROLE_USER'
                ? 'Votre inscription a bien été enregistrée ! Votre compte patient est en attente de validation par le secrétariat du cabinet avant votre première connexion.'
                : 'Votre inscription a bien été enregistrée ! Votre compte professionnel est en attente de validation par l\'administrateur du cabinet avant votre première connexion.';
            $this->addFlash('info', $message);

            return $this->redirectToRoute('app_login');
        }

        return $this->render('security/register.html.twig', [
            'registrationForm' => $form,
        ]);
    }
}
