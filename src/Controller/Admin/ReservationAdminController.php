<?php

namespace App\Controller\Admin;

use App\Entity\Reservation;
use App\Entity\Ressource;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

// CONTRÔLEUR GESTION DES RÉSERVATIONS (admin) : liste, validation, refus, email
#[Route('/admin/reservation')]
#[IsGranted('ROLE_ADMIN')]
final class ReservationAdminController extends AbstractController
{
    // Logger : pour garder une trace des erreurs d'envoi d'email
    public function __construct(private LoggerInterface $logger)
    {
    }

    // Liste de toutes les réservations + filtre par statut (?statut=)
    #[Route('/', name: 'admin_reservation_index', methods: ['GET'])]
    public function index(Request $request, ReservationRepository $repo): Response
    {
        $statut = $request->query->get('statut');

        return $this->render('admin/reservation/index.html.twig', [
            'reservations' => $repo->findBy($statut ? ['statut' => $statut] : [], ['dateDebut' => 'DESC']),
            'statut' => $statut,
        ]);
    }

    // Validation d'une réservation (vérifie : en attente, ressource disponible, pas de conflit) + email
    #[Route('/{id}/valider', name: 'admin_reservation_valider', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function valider(Request $request, Reservation $reservation, EntityManagerInterface $em, MailerInterface $mailer, ReservationRepository $repo): Response
    {
        if (!$this->isCsrfTokenValid('valider'.$reservation->getId(), $request->getPayload()->getString('_token'))) {
            return $this->redirectToRoute('admin_reservation_index');
        }

        // On ne peut valider qu'une demande encore en attente (pas une demande annulée ou déjà refusée).
        if (Reservation::STATUT_EN_ATTENTE !== $reservation->getStatut()) {
            $this->addFlash('danger', 'Cette réservation a déjà été traitée.');
        } elseif (Ressource::ETAT_DISPONIBLE !== $reservation->getRessource()->getEtat()) {
            $this->addFlash('danger', 'Impossible de valider : la ressource est en maintenance.');
        } elseif ($repo->hasConflict($reservation->getRessource(), $reservation->getDateDebut(), $reservation->getDateFin(), $reservation->getId())) {
            $this->addFlash('danger', 'Impossible de valider : une autre réservation occupe déjà ce créneau.');
        } else {
            $reservation->setStatut(Reservation::STATUT_VALIDEE);
            $em->flush();
            $this->notifier($mailer, $reservation, 'validée');
            $this->addFlash('success', 'Réservation validée.');
        }

        return $this->redirectToRoute('admin_reservation_index');
    }

    // Refus d'une réservation (seulement si en attente) + email
    #[Route('/{id}/refuser', name: 'admin_reservation_refuser', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function refuser(Request $request, Reservation $reservation, EntityManagerInterface $em, MailerInterface $mailer): Response
    {
        if (!$this->isCsrfTokenValid('refuser'.$reservation->getId(), $request->getPayload()->getString('_token'))) {
            return $this->redirectToRoute('admin_reservation_index');
        }

        // On ne peut refuser qu'une demande encore en attente.
        if (Reservation::STATUT_EN_ATTENTE !== $reservation->getStatut()) {
            $this->addFlash('danger', 'Cette réservation a déjà été traitée.');
        } else {
            $reservation->setStatut(Reservation::STATUT_REFUSEE);
            $em->flush();
            $this->notifier($mailer, $reservation, 'refusée');
            $this->addFlash('warning', 'Réservation refusée.');
        }

        return $this->redirectToRoute('admin_reservation_index');
    }

    // Notification par email de l'utilisateur
    /** Envoie un email à l'utilisateur. Une erreur d'envoi ne doit pas bloquer l'action. */
    private function notifier(MailerInterface $mailer, Reservation $reservation, string $etat): void
    {
        try {
            $mailer->send((new Email())
                ->from('no-reply@ecole.tn')
                ->to($reservation->getUser()->getEmail())
                ->subject('Votre réservation a été '.$etat)
                ->text(sprintf(
                    'Votre réservation de « %s » du %s au %s a été %s.',
                    $reservation->getRessource()->getNom(),
                    $reservation->getDateDebut()->format('d/m/Y H:i'),
                    $reservation->getDateFin()->format('d/m/Y H:i'),
                    $etat,
                )));
        } catch (\Throwable $e) {
            // L'action reste valable même si l'email échoue, mais on garde une trace
            // dans les logs (var/log/dev.log) pour pouvoir comprendre le problème.
            $this->logger->error('Email de réservation non envoyé : '.$e->getMessage());
        }
    }
}
