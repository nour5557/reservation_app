<?php

namespace App\Controller\Admin;

use App\Entity\Reservation;
use App\Repository\ReservationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
final class DashboardController extends AbstractController
{
    // Statistiques : heures réservées par ressource, réservations par heure, compteurs (total, en attente, validées)
    #[Route('/admin/dashboard', name: 'admin_dashboard')]
    public function index(ReservationRepository $repo): Response
    {
        $heures = [];                      // heures réservées par ressource
        $parHeure = array_fill(8, 11, 0);  // nombre de réservations par heure de début (8h → 18h)

        foreach ($repo->findBy(['statut' => Reservation::STATUT_VALIDEE]) as $r) {
            $nom = $r->getRessource()->getNom();
            $duree = ($r->getDateFin()->getTimestamp() - $r->getDateDebut()->getTimestamp()) / 3600;
            $heures[$nom] = ($heures[$nom] ?? 0) + $duree;

            $h = (int) $r->getDateDebut()->format('G');
            if (isset($parHeure[$h])) {
                ++$parHeure[$h];
            }
        }
        arsort($heures);

        return $this->render('admin/dashboard.html.twig', [
            'labels' => array_keys($heures),
            'data' => array_map(fn ($v) => round($v, 1), array_values($heures)),
            'heuresLabels' => array_map(fn ($h) => $h.'h', array_keys($parHeure)),
            'heuresData' => array_values($parHeure),
            'total' => $repo->count([]),
            'enAttente' => $repo->count(['statut' => Reservation::STATUT_EN_ATTENTE]),
            'validees' => $repo->count(['statut' => Reservation::STATUT_VALIDEE]),
        ]);
    }
}
