<?php

namespace App\Repository;

use App\Entity\Message;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Message>
 */
class MessageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Message::class);
    }

    public function countUnreadForUser(User $user): int
    {
        return (int) $this->createQueryBuilder('m')
            ->select('COUNT(m.id)')
            ->andWhere('m.destinataire = :user')
            ->andWhere('m.estLu = :lu')
            ->setParameter('user', $user)
            ->setParameter('lu', false)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Liste tous les messages impliquant l'utilisateur pour construire ses conversations.
     *
     * @return Message[]
     */
    public function findAllInvolvingUser(User $user): array
    {
        return $this->createQueryBuilder('m')
            ->leftJoin('m.expediteur', 'e')->addSelect('e')
            ->leftJoin('m.destinataire', 'd')->addSelect('d')
            ->andWhere('m.expediteur = :user OR m.destinataire = :user')
            ->setParameter('user', $user)
            ->orderBy('m.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Fil de discussion instantané entre deux utilisateurs.
     *
     * @return Message[]
     */
    public function findConversationBetween(User $userA, User $userB): array
    {
        return $this->createQueryBuilder('m')
            ->leftJoin('m.expediteur', 'e')->addSelect('e')
            ->leftJoin('m.destinataire', 'd')->addSelect('d')
            ->andWhere('(m.expediteur = :a AND m.destinataire = :b) OR (m.expediteur = :b AND m.destinataire = :a)')
            ->setParameter('a', $userA)
            ->setParameter('b', $userB)
            ->orderBy('m.createdAt', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
