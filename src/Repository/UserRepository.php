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

    private function isPurePatient(User $user): bool
    {
        $roles = $user->getRoles();

        return !in_array('ROLE_ADMIN', $roles, true)
            && !in_array('ROLE_SECRETAIRE', $roles, true)
            && !in_array('ROLE_DOCTEUR', $roles, true);
    }

    /**
     * @return User[]
     */
    private function findMatchingUsers(?string $query = null, bool $orderByActiveFirst = false): array
    {
        $qb = $this->createQueryBuilder('u');

        if ($orderByActiveFirst) {
            $qb->orderBy('u.isActive', 'ASC')->addOrderBy('u.createdAt', 'DESC');
        } else {
            $qb->orderBy('u.createdAt', 'DESC');
        }

        if ($query !== null && trim($query) !== '') {
            $term = '%' . mb_strtolower(trim($query)) . '%';
            $qb->andWhere('LOWER(u.nom) LIKE :term OR LOWER(u.prenom) LIKE :term OR LOWER(u.email) LIKE :term')
               ->setParameter('term', $term);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Liste des patients uniquement (compatible MySQL & PostgreSQL).
     *
     * @return User[]
     */
    public function searchPatients(?string $query = null, ?string $statut = null): array
    {
        $users = $this->findMatchingUsers($query, true);

        return array_values(array_filter($users, function (User $user) use ($statut): bool {
            if (!$this->isPurePatient($user)) {
                return false;
            }
            if ($statut === 'pending') {
                return !$user->isActive();
            }
            if ($statut === 'active') {
                return $user->isActive();
            }

            return true;
        }));
    }

    /**
     * Liste des utilisateurs gérables par l'admin (patients, secrétaires, docteurs).
     *
     * @return User[]
     */
    public function searchClientsAndSecretaires(?string $query = null, ?string $roleFilter = null): array
    {
        $users = $this->findMatchingUsers($query, false);

        return array_values(array_filter($users, function (User $user) use ($roleFilter): bool {
            $roles = $user->getRoles();
            if (in_array('ROLE_ADMIN', $roles, true)) {
                return false;
            }

            if ($roleFilter === 'ROLE_SECRETAIRE') {
                return in_array('ROLE_SECRETAIRE', $roles, true);
            }
            if ($roleFilter === 'ROLE_DOCTEUR') {
                return in_array('ROLE_DOCTEUR', $roles, true);
            }
            if ($roleFilter === 'ROLE_USER') {
                return $this->isPurePatient($user);
            }

            return true;
        }));
    }

    public function countClients(): int
    {
        return count($this->searchPatients());
    }

    public function countPendingPatients(): int
    {
        return count($this->searchPatients(null, 'pending'));
    }

    /**
     * Destinataires autorisés dans la messagerie interne.
     *
     * @return User[]
     */
    public function findMessagingRecipients(User $currentUser): array
    {
        $users = $this->createQueryBuilder('u')
            ->andWhere('u != :me')
            ->andWhere('u.isActive = :active')
            ->setParameter('me', $currentUser)
            ->setParameter('active', true)
            ->orderBy('u.nom', 'ASC')
            ->getQuery()
            ->getResult();

        $myRoles = $currentUser->getRoles();
        $isStaff = in_array('ROLE_ADMIN', $myRoles, true)
            || in_array('ROLE_SECRETAIRE', $myRoles, true)
            || in_array('ROLE_DOCTEUR', $myRoles, true);

        if ($isStaff) {
            return $users;
        }

        return array_values(array_filter($users, function (User $user): bool {
            $roles = $user->getRoles();

            return in_array('ROLE_DOCTEUR', $roles, true)
                || in_array('ROLE_SECRETAIRE', $roles, true);
        }));
    }
}
