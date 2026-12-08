<?php

namespace App\Controller;

use App\Entity\Reservation;
use App\Repository\ReservationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

// CONTRÔLEUR CALENDRIER : affiche les réservations validées dans un calendrier
#[IsGranted('ROLE_USER')]
final class CalendrierController extends AbstractController
{
    // Page du calendrier
    #[Route('/calendrier', name: 'app_calendrier')]
    public function index(): Response
    {
        return $this->render('calendrier/index.html.twig');
    }

    // API JSON : liste des réservations validées, lue par le calendrier (FullCalendar)
    #[Route('/api/reservations', name: 'api_reservations')]
    public function events(ReservationRepository $repo): JsonResponse
    {
        // Une couleur par ressource, pour bien distinguer les réservations dans le calendrier.
        $couleurs = ['#0d6efd', '#198754', '#dc3545', '#fd7e14', '#6f42c1', '#20c997', '#d63384', '#6c757d'];

        $events = [];
        foreach ($repo->findBy(['statut' => Reservation::STATUT_VALIDEE]) as $r) {
            // Le motif est une info privée : on ne le montre qu'à son auteur et aux admins.
            $title = $r->getRessource()->getNom();
            if ($this->isGranted('ROLE_ADMIN') || $r->getUser() === $this->getUser()) {
                $title .= ' – '.$r->getMotif();
            }

            $events[] = [
                'title' => $title,
                // Format sans fuseau horaire : le calendrier affiche l'heure exactement
                // comme elle a été saisie (sinon il peut y avoir 1h de décalage).
                'start' => $r->getDateDebut()->format('Y-m-d\\TH:i:s'),
                'end' => $r->getDateFin()->format('Y-m-d\\TH:i:s'),
                // On choisit la couleur grâce à l'id de la ressource (% = reste de la division),
                // donc une même ressource a toujours la même couleur.
                'color' => $couleurs[$r->getRessource()->getId() % count($couleurs)],
            ];
        }

        return $this->json($events);
    }
}
