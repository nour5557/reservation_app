<?php

namespace App\Controller;

use App\Entity\Ressource;
use App\Form\RessourceType;
use App\Repository\RessourceRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

// CONTRÔLEUR RESSOURCES : liste/recherche et détail pour tous, ajout/modif/suppression pour l'admin
#[Route('/ressource')]
final class RessourceController extends AbstractController
{
    // Liste des ressources + recherche (paramètre ?q=) + pagination (paramètre ?page=)
    #[Route('/', name: 'app_ressource_index', methods: ['GET'])]
    public function index(Request $request, RessourceRepository $repo): Response
    {
        $q = $request->query->get('q');
        $page = max(1, $request->query->getInt('page', 1)); // page 1 si absent ou invalide

        $ressources = $repo->search($q, $page);
        // Nombre de pages = total / nombre par page, arrondi au-dessus (au moins 1 page)
        $nbPages = max(1, (int) ceil(count($ressources) / RessourceRepository::PAR_PAGE));

        return $this->render('ressource/index.html.twig', [
            'ressources' => $ressources,
            'q' => $q,
            'page' => $page,
            'nbPages' => $nbPages,
        ]);
    }

    // Création d'une ressource (admin)
    #[Route('/new', name: 'app_ressource_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $ressource = new Ressource();
        $form = $this->createForm(RessourceType::class, $ressource);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($ressource);
            $em->flush();
            $this->addFlash('success', 'Ressource ajoutée.');

            return $this->redirectToRoute('app_ressource_index');
        }

        return $this->render('ressource/new.html.twig', ['form' => $form]);
    }

    // Détail d'une ressource
    #[Route('/{id}', name: 'app_ressource_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Ressource $ressource): Response
    {
        return $this->render('ressource/show.html.twig', ['ressource' => $ressource]);
    }

    // Modification d'une ressource (admin)
    #[Route('/{id}/edit', name: 'app_ressource_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function edit(Request $request, Ressource $ressource, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(RessourceType::class, $ressource);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Ressource modifiée.');

            return $this->redirectToRoute('app_ressource_index');
        }

        return $this->render('ressource/edit.html.twig', ['form' => $form, 'ressource' => $ressource]);
    }

    // Suppression d'une ressource (admin, refusée si elle a des réservations)
    #[Route('/{id}/delete', name: 'app_ressource_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function delete(Request $request, Ressource $ressource, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete'.$ressource->getId(), $request->getPayload()->getString('_token'))) {
            if (!$ressource->getReservations()->isEmpty()) {
                $this->addFlash('danger', 'Impossible de supprimer : cette ressource a des réservations. Passez-la en maintenance à la place.');
            } else {
                $em->remove($ressource);
                $em->flush();
                $this->addFlash('success', 'Ressource supprimée.');
            }
        }

        return $this->redirectToRoute('app_ressource_index');
    }
}
