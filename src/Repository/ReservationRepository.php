<?php

namespace App\Repository;

use App\Entity\Reservation;
use App\Entity\Ressource;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Reservation>
 */
class ReservationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reservation::class);
    }

    /**
     * Vrai si un créneau chevauche une réservation en attente ou validée de la même ressource.
     * Chevauchement : nouveau.debut < existant.fin ET nouveau.fin > existant.debut
     */
    public function hasConflict(Ressource $ressource, \DateTimeInterface $debut, \DateTimeInterface $fin, ?int $excludeId = null): bool
    {
        $qb = $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->where('r.ressource = :ressource')
            ->andWhere('r.statut IN (:statuts)')
            ->andWhere('r.dateDebut < :fin')
            ->andWhere('r.dateFin > :debut')
            ->setParameter('ressource', $ressource)
            ->setParameter('statuts', [Reservation::STATUT_EN_ATTENTE, Reservation::STATUT_VALIDEE])
            ->setParameter('debut', $debut)
            ->setParameter('fin', $fin);

        if ($excludeId) {
            $qb->andWhere('r.id != :id')->setParameter('id', $excludeId);
        }

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }
}
