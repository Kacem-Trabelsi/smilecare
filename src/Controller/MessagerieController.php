<?php

namespace App\Controller;

use App\Entity\Message;
use App\Entity\User;
use App\Repository\MessageRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/messagerie')]
#[IsGranted('ROLE_USER')]
class MessagerieController extends AbstractController
{
    #[Route('', name: 'app_messagerie', methods: ['GET'])]
    public function index(
        Request $request,
        MessageRepository $messageRepository,
        UserRepository $userRepository,
        EntityManagerInterface $em,
    ): Response {
        /** @var User $currentUser */
        $currentUser = $this->getUser();
        $allMessages = $messageRepository->findAllInvolvingUser($currentUser);

        // Regroupe les conversations par interlocuteur
        $conversations = [];
        foreach ($allMessages as $msg) {
            $other = $msg->getExpediteur() === $currentUser ? $msg->getDestinataire() : $msg->getExpediteur();
            if ($other === null) {
                continue;
            }
            $otherId = (int) $other->getId();
            if (!isset($conversations[$otherId])) {
                $conversations[$otherId] = [
                    'interlocuteur' => $other,
                    'dernierMessage' => $msg,
                    'nonLus' => 0,
                ];
            }
            if ($msg->getDestinataire() === $currentUser && !$msg->isEstLu()) {
                ++$conversations[$otherId]['nonLus'];
            }
        }

        $recipients = $userRepository->findMessagingRecipients($currentUser);
        $activeWithId = $request->query->getInt('with', 0);

        $activeInterlocuteur = null;
        if ($activeWithId > 0) {
            $candidate = $userRepository->find($activeWithId);
            if ($candidate instanceof User && $candidate !== $currentUser) {
                $activeInterlocuteur = $candidate;
            }
        } elseif ($conversations !== []) {
            $first = reset($conversations);
            $activeInterlocuteur = $first['interlocuteur'];
        }

        $thread = [];
        if ($activeInterlocuteur !== null) {
            $thread = $messageRepository->findConversationBetween($currentUser, $activeInterlocuteur);
            $hasUpdated = false;
            foreach ($thread as $m) {
                if ($m->getDestinataire() === $currentUser && !$m->isEstLu()) {
                    $m->setEstLu(true);
                    $hasUpdated = true;
                }
            }
            if ($hasUpdated) {
                $em->flush();
                if (isset($conversations[(int) $activeInterlocuteur->getId()])) {
                    $conversations[(int) $activeInterlocuteur->getId()]['nonLus'] = 0;
                }
            }
        }

        return $this->render('messagerie/index.html.twig', [
            'conversations' => $conversations,
            'recipients' => $recipients,
            'activeInterlocuteur' => $activeInterlocuteur,
            'thread' => $thread,
        ]);
    }

    #[Route('/envoyer', name: 'app_messagerie_send', methods: ['POST'])]
    public function send(
        Request $request,
        UserRepository $userRepository,
        EntityManagerInterface $em,
    ): Response {
        if (!$this->isCsrfTokenValid('send_message', $request->getPayload()->getString('_token'))) {
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse(['error' => 'Jeton CSRF invalide.'], Response::HTTP_FORBIDDEN);
            }
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('app_messagerie');
        }

        /** @var User $currentUser */
        $currentUser = $this->getUser();
        $destinataireId = $request->getPayload()->getInt('destinataire_id', 0);
        $sujet = trim($request->getPayload()->getString('sujet', 'Message instantané'));
        $contenu = trim($request->getPayload()->getString('contenu'));

        if ($contenu === '' || mb_strlen($contenu) > 4000) {
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse(['error' => 'Le message ne peut pas être vide.'], Response::HTTP_BAD_REQUEST);
            }
            $this->addFlash('warning', 'Veuillez saisir un message valide.');

            return $this->redirectToRoute('app_messagerie', ['with' => $destinataireId]);
        }

        $allowedRecipients = $userRepository->findMessagingRecipients($currentUser);
        $destinataire = null;
        foreach ($allowedRecipients as $candidate) {
            if ($candidate->getId() === $destinataireId) {
                $destinataire = $candidate;
                break;
            }
        }

        if ($destinataire === null) {
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse(['error' => 'Destinataire non autorisé.'], Response::HTTP_FORBIDDEN);
            }
            $this->addFlash('danger', 'Destinataire introuvable ou non autorisé.');

            return $this->redirectToRoute('app_messagerie');
        }

        $message = (new Message())
            ->setExpediteur($currentUser)
            ->setDestinataire($destinataire)
            ->setSujet($sujet !== '' ? mb_substr($sujet, 0, 180) : 'Message instantané')
            ->setContenu($contenu)
            ->setEstLu(false);

        $em->persist($message);
        $em->flush();

        if ($request->isXmlHttpRequest()) {
            return new JsonResponse([
                'id' => $message->getId(),
                'sujet' => $message->getSujet(),
                'contenu' => $message->getContenu(),
                'createdAt' => $message->getCreatedAt()->format('H:i'),
                'fullDate' => $message->getCreatedAt()->format('d/m/Y H:i'),
                'isMine' => true,
                'isRead' => false,
                'senderName' => $currentUser->getNomComplet(),
            ]);
        }

        $this->addFlash('success', 'Message envoyé à ' . $destinataire->getNomComplet() . '.');

        return $this->redirectToRoute('app_messagerie', ['with' => $destinataire->getId()]);
    }

    #[Route('/poll/{id}', name: 'app_messagerie_poll', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function poll(
        User $interlocuteur,
        MessageRepository $messageRepository,
        EntityManagerInterface $em,
    ): JsonResponse {
        /** @var User $currentUser */
        $currentUser = $this->getUser();
        $thread = $messageRepository->findConversationBetween($currentUser, $interlocuteur);

        $updated = false;
        $data = [];
        foreach ($thread as $m) {
            if ($m->getDestinataire() === $currentUser && !$m->isEstLu()) {
                $m->setEstLu(true);
                $updated = true;
            }
            $data[] = [
                'id' => $m->getId(),
                'sujet' => $m->getSujet(),
                'contenu' => $m->getContenu(),
                'createdAt' => $m->getCreatedAt()->format('H:i'),
                'fullDate' => $m->getCreatedAt()->format('d/m/Y H:i'),
                'isMine' => $m->getExpediteur() === $currentUser,
                'isRead' => $m->isEstLu(),
                'senderName' => $m->getExpediteur()?->getNomComplet() ?? '',
            ];
        }

        if ($updated) {
            $em->flush();
        }

        return new JsonResponse(['messages' => $data]);
    }
}
