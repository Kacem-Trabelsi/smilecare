<?php

namespace App\Repository;

use App\Entity\Facture;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Facture>
 */
class FactureRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Facture::class);
    }

    public function getTotalRevenuPaye(): float
    {
        $result = $this->createQueryBuilder('f')
            ->select('COALESCE(SUM(f.montant), 0)')
            ->andWhere('f.statut = :statut')
            ->setParameter('statut', Facture::STATUT_PAYEE)
            ->getQuery()
            ->getSingleScalarResult();

        return (float) $result;
    }

    public function countByStatut(string $statut): int
    {
        return (int) $this->createQueryBuilder('f')
            ->select('COUNT(f.id)')
            ->andWhere('f.statut = :statut')
            ->setParameter('statut', $statut)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @return Facture[]
     */
    public function findByClient(User $client): array
    {
        return $this->createQueryBuilder('f')
            ->join('f.rendezVous', 'r')->addSelect('r')
            ->join('r.service', 's')->addSelect('s')
            ->andWhere('r.client = :client')
            ->setParameter('client', $client)
            ->orderBy('f.dateEmission', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
