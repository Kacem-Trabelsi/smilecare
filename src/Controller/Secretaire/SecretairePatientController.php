<?php

namespace App\Controller\Secretaire;

use App\Entity\User;
use App\Form\PatientSecretaireType;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/secretaire/patients')]
#[IsGranted('ROLE_SECRETAIRE')]
class SecretairePatientController extends AbstractController
{
    #[Route('', name: 'secretaire_patient_index', methods: ['GET'])]
    public function index(Request $request, UserRepository $repository): Response
    {
        $q = $request->query->getString('q');

        return $this->render('secretaire/patient/index.html.twig', [
            'patients' => $repository->searchPatients($q !== '' ? $q : null),
            'search' => $q,
        ]);
    }

    #[Route('/nouveau', name: 'secretaire_patient_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        UserPasswordHasherInterface $hasher,
        EntityManagerInterface $em,
    ): Response {
        $patient = new User();
        $form = $this->createForm(PatientSecretaireType::class, $patient, ['is_edit' => false]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $patient->setRoles(['ROLE_USER']);
            $patient->setIsActive(true);
            $plain = (string) $form->get('plainPassword')->getData();
            $patient->setPassword($hasher->hashPassword($patient, $plain));

            $em->persist($patient);
            $em->flush();

            $this->addFlash('success', 'Dossier patient créé avec succès.');

            return $this->redirectToRoute('secretaire_patient_index');
        }

        return $this->render('secretaire/patient/form.html.twig', [
            'form' => $form,
            'patient' => $patient,
            'is_edit' => false,
        ]);
    }

    #[Route('/{id}/modifier', name: 'secretaire_patient_edit', methods: ['GET', 'POST'])]
    public function edit(User $patient, Request $request, EntityManagerInterface $em): Response
    {
        if (in_array('ROLE_ADMIN', $patient->getRoles(), true) || in_array('ROLE_SECRETAIRE', $patient->getRoles(), true)) {
            throw $this->createAccessDeniedException('Vous ne pouvez modifier que les fiches patients.');
        }

        $form = $this->createForm(PatientSecretaireType::class, $patient, ['is_edit' => true]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Coordonnées du patient mises à jour.');

            return $this->redirectToRoute('secretaire_patient_index');
        }

        return $this->render('secretaire/patient/form.html.twig', [
            'form' => $form,
            'patient' => $patient,
            'is_edit' => true,
        ]);
    }
}
