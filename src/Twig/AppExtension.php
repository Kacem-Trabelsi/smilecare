<?php

namespace App\Twig;

use App\Entity\User;
use App\Repository\MessageRepository;
use App\Service\PanierService;
use Symfony\Bundle\SecurityBundle\Security;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class AppExtension extends AbstractExtension
{
    public function __construct(
        private readonly PanierService $panierService,
        private readonly MessageRepository $messageRepository,
        private readonly Security $security,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('panier_count', [$this, 'getPanierCount']),
            new TwigFunction('unread_messages_count', [$this, 'getUnreadMessagesCount']),
        ];
    }

    public function getPanierCount(): int
    {
        try {
            return $this->panierService->getCount();
        } catch (\Throwable) {
            return 0;
        }
    }

    public function getUnreadMessagesCount(): int
    {
        try {
            $user = $this->security->getUser();
            if (!$user instanceof User) {
                return 0;
            }

            return $this->messageRepository->countUnreadForUser($user);
        } catch (\Throwable) {
            return 0;
        }
    }
}
