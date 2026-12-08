<?php

namespace App\Controller;

use App\Entity\Reservation;
use App\Form\ReservationType;
use App\Repository\ReservationRepository;
use App\Repository\RessourceRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

// CONTRÔLEUR RÉSERVATIONS (côté utilisateur connecté)
#[Route('/reservation')]
#[IsGranted('ROLE_USER')]
final class ReservationController extends AbstractController
{
    // Mes réservations (celles de l'utilisateur connecté)
    #[Route('/', name: 'app_reservation_index', methods: ['GET'])]
    public function index(ReservationRepository $repo): Response
    {
        return $this->render('reservation/index.html.twig', [
            'reservations' => $repo->findBy(['user' => $this->getUser()], ['dateDebut' => 'DESC']),
        ]);
    }

    // Création d'une réservation + vérification des conflits de créneau (statut : en attente)
    #[Route('/new', name: 'app_reservation_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $em,
        ReservationRepository $repo,
        RessourceRepository $ressourceRepo,
    ): Response {
        // Les administrateurs gèrent les réservations, ils ne peuvent pas en faire.
        if ($this->isGranted('ROLE_ADMIN')) {
            $this->addFlash('warning', 'Un administrateur ne peut pas faire de réservation.');

            return $this->redirectToRoute('admin_reservation_index');
        }

        $reservation = new Reservation();

        // Pré-sélection depuis le bouton « Réserver » (?ressource=ID)
        if ($id = $request->query->getInt('ressource')) {
            $reservation->setRessource($ressourceRepo->find($id));
        }

        $form = $this->createForm(ReservationType::class, $reservation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($repo->hasConflict($reservation->getRessource(), $reservation->getDateDebut(), $reservation->getDateFin())) {
                $form->addError(new FormError('Cette ressource est déjà réservée sur ce créneau.'));
            } else {
                $reservation->setUser($this->getUser());
                $reservation->setStatut(Reservation::STATUT_EN_ATTENTE);
                $em->persist($reservation);
                $em->flush();

                $this->addFlash('success', 'Votre demande a été envoyée. Elle sera examinée par un administrateur.');

                return $this->redirectToRoute('app_reservation_index');
            }
        }

        return $this->render('reservation/new.html.twig', ['form' => $form]);
    }

    // Annulation d'une réservation par son auteur (seulement si encore en attente)
    #[Route('/{id}/annuler', name: 'app_reservation_annuler', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function annuler(Request $request, Reservation $reservation, EntityManagerInterface $em): Response
    {
        if ($reservation->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        if ($this->isCsrfTokenValid('annuler'.$reservation->getId(), $request->getPayload()->getString('_token'))
            && Reservation::STATUT_EN_ATTENTE === $reservation->getStatut()) {
            $reservation->setStatut(Reservation::STATUT_ANNULEE);
            $em->flush();
            $this->addFlash('success', 'Réservation annulée.');
        }

        return $this->redirectToRoute('app_reservation_index');
    }
}
