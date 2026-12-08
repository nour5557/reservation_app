<?php

namespace App\Repository;

use App\Entity\Ressource;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Ressource>
 */
class RessourceRepository extends ServiceEntityRepository
{
    // Nombre de ressources affichées par page
    public const PAR_PAGE = 10;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Ressource::class);
    }

    /**
     * Recherche les ressources dont le nom contient le texte tapé, page par page.
     * Si rien n'est tapé, on renvoie toutes les ressources (une page à la fois).
     * Le Paginator de Doctrine donne les ressources de la page ET le nombre total (count()).
     *
     * @return Paginator<Ressource>
     */
    public function search(?string $q, int $page = 1): Paginator
    {
        $qb = $this->createQueryBuilder('r')
            ->leftJoin('r.categorie', 'c')->addSelect('c') // évite une requête par ligne pour la catégorie
            ->orderBy('r.nom', 'ASC')
            ->setFirstResult(($page - 1) * self::PAR_PAGE) // on saute les pages précédentes
            ->setMaxResults(self::PAR_PAGE);               // on garde une seule page

        if ($q) {
            $qb->andWhere('r.nom LIKE :q')->setParameter('q', '%'.$q.'%');
        }

        return new Paginator($qb);
    }
}
