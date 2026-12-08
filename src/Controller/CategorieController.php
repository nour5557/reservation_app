<?php

namespace App\Controller;

use App\Entity\Categorie;
use App\Form\CategorieType;
use App\Repository\CategorieRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

// CONTRÔLEUR CATÉGORIES (admin seulement) : CRUD des catégories
#[Route('/admin/categorie')]
#[IsGranted('ROLE_ADMIN')]
final class CategorieController extends AbstractController
{
    // Liste des catégories (triées par nom)
    #[Route('/', name: 'app_categorie_index', methods: ['GET'])]
    public function index(CategorieRepository $repo): Response
    {
        return $this->render('categorie/index.html.twig', [
            'categories' => $repo->findBy([], ['nom' => 'ASC']),
        ]);
    }

    // Création d'une catégorie
    #[Route('/new', name: 'app_categorie_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $categorie = new Categorie();
        $form = $this->createForm(CategorieType::class, $categorie);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($categorie);
            $em->flush();
            $this->addFlash('success', 'Catégorie ajoutée.');

            return $this->redirectToRoute('app_categorie_index');
        }

        return $this->render('categorie/new.html.twig', ['form' => $form]);
    }

    // Modification d'une catégorie
    #[Route('/{id}/edit', name: 'app_categorie_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, Categorie $categorie, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(CategorieType::class, $categorie);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Catégorie modifiée.');

            return $this->redirectToRoute('app_categorie_index');
        }

        return $this->render('categorie/edit.html.twig', ['form' => $form, 'categorie' => $categorie]);
    }

    // Suppression d'une catégorie (refusée si elle contient des ressources)
    #[Route('/{id}', name: 'app_categorie_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, Categorie $categorie, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete'.$categorie->getId(), $request->getPayload()->getString('_token'))) {
            if (!$categorie->getRessources()->isEmpty()) {
                $this->addFlash('danger', 'Impossible de supprimer : des ressources utilisent cette catégorie.');
            } else {
                $em->remove($categorie);
                $em->flush();
                $this->addFlash('success', 'Catégorie supprimée.');
            }
        }

        return $this->redirectToRoute('app_categorie_index');
    }
}
