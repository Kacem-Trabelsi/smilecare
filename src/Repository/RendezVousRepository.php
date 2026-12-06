<?php

namespace App\Repository;

use App\Entity\RendezVous;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<RendezVous>
 */
class RendezVousRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RendezVous::class);
    }

    /**
     * @return RendezVous[]
     */
    public function findByClient(User $client): array
    {
        return $this->createQueryBuilder('r')
            ->leftJoin('r.service', 's')->addSelect('s')
            ->leftJoin('r.praticien', 'p')->addSelect('p')
            ->leftJoin('r.facture', 'f')->addSelect('f')
            ->andWhere('r.client = :client')
            ->setParameter('client', $client)
            ->orderBy('r.dateHeure', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return RendezVous[]
     */
    public function findFiltered(?string $statut = null, ?string $search = null): array
    {
        $qb = $this->createQueryBuilder('r')
            ->leftJoin('r.client', 'c')->addSelect('c')
            ->leftJoin('r.service', 's')->addSelect('s')
            ->leftJoin('r.praticien', 'p')->addSelect('p')
            ->leftJoin('r.facture', 'f')->addSelect('f')
            ->orderBy('r.dateHeure', 'DESC');

        if ($statut !== null && $statut !== '') {
            $qb->andWhere('r.statut = :statut')
               ->setParameter('statut', $statut);
        }

        if ($search !== null && trim($search) !== '') {
            $term = '%' . mb_strtolower(trim($search)) . '%';
            $qb->andWhere('LOWER(r.reference) LIKE :term OR LOWER(c.nom) LIKE :term OR LOWER(c.prenom) LIKE :term OR LOWER(s.titre) LIKE :term')
               ->setParameter('term', $term);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * @return array<string, int>
     */
    public function countByStatut(): array
    {
        $rows = $this->createQueryBuilder('r')
            ->select('r.statut AS statut, COUNT(r.id) AS total')
            ->groupBy('r.statut')
            ->getQuery()
            ->getArrayResult();

        $counts = [
            RendezVous::STATUT_EN_ATTENTE => 0,
            RendezVous::STATUT_CONFIRME => 0,
            RendezVous::STATUT_TERMINE => 0,
            RendezVous::STATUT_ANNULE => 0,
        ];

        foreach ($rows as $row) {
            $counts[$row['statut']] = (int) $row['total'];
        }

        return $counts;
    }

    /**
     * Rendez-vous du jour.
     *
     * @return RendezVous[]
     */
    public function findToday(): array
    {
        $start = new \DateTimeImmutable('today 00:00:00');
        $end = new \DateTimeImmutable('today 23:59:59');

        return $this->createQueryBuilder('r')
            ->leftJoin('r.client', 'c')->addSelect('c')
            ->leftJoin('r.service', 's')->addSelect('s')
            ->leftJoin('r.praticien', 'p')->addSelect('p')
            ->andWhere('r.dateHeure BETWEEN :start AND :end')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->orderBy('r.dateHeure', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Top services par nombre de réservations.
     *
     * @return array<int, array{titre: string, total: int}>
     */
    public function getTopServices(int $limit = 5): array
    {
        return $this->createQueryBuilder('r')
            ->select('s.titre AS titre, COUNT(r.id) AS total')
            ->join('r.service', 's')
            ->groupBy('s.id, s.titre')
            ->orderBy('total', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getArrayResult();
    }
}
