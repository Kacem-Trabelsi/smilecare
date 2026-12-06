<?php

namespace App\Repository;

use App\Entity\Service;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Service>
 */
class ServiceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Service::class);
    }

    /**
     * Recherche et filtrage sécurisé des soins (requêtes paramétrées Doctrine).
     *
     * @return Service[]
     */
    public function searchAndFilter(?string $keyword, ?int $categorieId, ?float $maxTarif, bool $onlyAvailable = true): array
    {
        $qb = $this->createQueryBuilder('s')
            ->leftJoin('s.categorie', 'c')
            ->addSelect('c')
            ->orderBy('s.titre', 'ASC');

        if ($onlyAvailable) {
            $qb->andWhere('s.isDisponible = :available')
               ->setParameter('available', true);
        }

        if ($keyword !== null && trim($keyword) !== '') {
            $term = '%' . mb_strtolower(trim($keyword)) . '%';
            $qb->andWhere('LOWER(s.titre) LIKE :term OR LOWER(s.description) LIKE :term')
               ->setParameter('term', $term);
        }

        if ($categorieId !== null && $categorieId > 0) {
            $qb->andWhere('c.id = :categorieId')
               ->setParameter('categorieId', $categorieId);
        }

        if ($maxTarif !== null && $maxTarif > 0) {
            $qb->andWhere('s.tarif <= :maxTarif')
               ->setParameter('maxTarif', $maxTarif);
        }

        return $qb->getQuery()->getResult();
    }
}
