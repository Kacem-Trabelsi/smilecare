<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository implements PasswordUpgraderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $user->setPassword($newHashedPassword);
        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();
    }

    /**
     * Liste des patients uniquement (exclut admin, secrétaire et docteur).
     *
     * @return User[]
     */
    public function searchPatients(?string $query = null, ?string $statut = null): array
    {
        $qb = $this->createQueryBuilder('u')
            ->andWhere('u.roles NOT LIKE :adminRole')
            ->andWhere('u.roles NOT LIKE :secretaireRole')
            ->andWhere('u.roles NOT LIKE :docteurRole')
            ->setParameter('adminRole', '%ROLE_ADMIN%')
            ->setParameter('secretaireRole', '%ROLE_SECRETAIRE%')
            ->setParameter('docteurRole', '%ROLE_DOCTEUR%')
            ->orderBy('u.isActive', 'ASC')
            ->addOrderBy('u.createdAt', 'DESC');

        if ($statut === 'pending') {
            $qb->andWhere('u.isActive = :active')->setParameter('active', false);
        } elseif ($statut === 'active') {
            $qb->andWhere('u.isActive = :active')->setParameter('active', true);
        }

        if ($query !== null && trim($query) !== '') {
            $term = '%' . mb_strtolower(trim($query)) . '%';
            $qb->andWhere('LOWER(u.nom) LIKE :term OR LOWER(u.prenom) LIKE :term OR LOWER(u.email) LIKE :term')
               ->setParameter('term', $term);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Liste des utilisateurs gérables par l'admin (patients, secrétaires, docteurs).
     *
     * @return User[]
     */
    public function searchClientsAndSecretaires(?string $query = null, ?string $roleFilter = null): array
    {
        $qb = $this->createQueryBuilder('u')
            ->andWhere('u.roles NOT LIKE :adminRole')
            ->setParameter('adminRole', '%ROLE_ADMIN%')
            ->orderBy('u.createdAt', 'DESC');

        if ($roleFilter === 'ROLE_SECRETAIRE') {
            $qb->andWhere('u.roles LIKE :secRole')
               ->setParameter('secRole', '%ROLE_SECRETAIRE%');
        } elseif ($roleFilter === 'ROLE_DOCTEUR') {
            $qb->andWhere('u.roles LIKE :docRole')
               ->setParameter('docRole', '%ROLE_DOCTEUR%');
        } elseif ($roleFilter === 'ROLE_USER') {
            $qb->andWhere('u.roles NOT LIKE :secRole')
               ->andWhere('u.roles NOT LIKE :docRole')
               ->setParameter('secRole', '%ROLE_SECRETAIRE%')
               ->setParameter('docRole', '%ROLE_DOCTEUR%');
        }

        if ($query !== null && trim($query) !== '') {
            $term = '%' . mb_strtolower(trim($query)) . '%';
            $qb->andWhere('LOWER(u.nom) LIKE :term OR LOWER(u.prenom) LIKE :term OR LOWER(u.email) LIKE :term')
               ->setParameter('term', $term);
        }

        return $qb->getQuery()->getResult();
    }

    public function countClients(): int
    {
        return (int) $this->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->andWhere('u.roles NOT LIKE :adminRole')
            ->andWhere('u.roles NOT LIKE :secretaireRole')
            ->andWhere('u.roles NOT LIKE :docteurRole')
            ->setParameter('adminRole', '%ROLE_ADMIN%')
            ->setParameter('secretaireRole', '%ROLE_SECRETAIRE%')
            ->setParameter('docteurRole', '%ROLE_DOCTEUR%')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countPendingPatients(): int
    {
        return (int) $this->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->andWhere('u.isActive = :active')
            ->andWhere('u.roles NOT LIKE :adminRole')
            ->andWhere('u.roles NOT LIKE :secretaireRole')
            ->andWhere('u.roles NOT LIKE :docteurRole')
            ->setParameter('active', false)
            ->setParameter('adminRole', '%ROLE_ADMIN%')
            ->setParameter('secretaireRole', '%ROLE_SECRETAIRE%')
            ->setParameter('docteurRole', '%ROLE_DOCTEUR%')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Destinataires autorisés dans la messagerie interne.
     * - Un patient peut écrire aux docteurs et aux secrétaires.
     * - Un docteur, secrétaire ou admin peut écrire aux patients, docteurs et secrétaires.
     *
     * @return User[]
     */
    public function findMessagingRecipients(User $currentUser): array
    {
        $qb = $this->createQueryBuilder('u')
            ->andWhere('u != :me')
            ->andWhere('u.isActive = :active')
            ->setParameter('me', $currentUser)
            ->setParameter('active', true)
            ->orderBy('u.nom', 'ASC');

        $roles = $currentUser->getRoles();
        $isStaff = in_array('ROLE_ADMIN', $roles, true)
            || in_array('ROLE_SECRETAIRE', $roles, true)
            || in_array('ROLE_DOCTEUR', $roles, true);

        if (!$isStaff) {
            $qb->andWhere('u.roles LIKE :docRole OR u.roles LIKE :secRole')
               ->setParameter('docRole', '%ROLE_DOCTEUR%')
               ->setParameter('secRole', '%ROLE_SECRETAIRE%');
        }

        return $qb->getQuery()->getResult();
    }
}
