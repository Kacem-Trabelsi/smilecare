<?php

namespace App\Repository;

use App\Entity\Avis;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Avis>
 */
class AvisRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Avis::class);
    }

    /**
     * @return Avis[]
     */
    public function findApprouves(int $limit = 6): array
    {
        return $this->createQueryBuilder('a')
            ->leftJoin('a.auteur', 'u')->addSelect('u')
            ->leftJoin('a.service', 's')->addSelect('s')
            ->andWhere('a.estApprouve = :approuve')
            ->setParameter('approuve', true)
            ->orderBy('a.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
