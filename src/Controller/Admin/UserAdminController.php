<?php

namespace App\Controller\Admin;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/user')]
#[IsGranted('ROLE_ADMIN')]
final class UserAdminController extends AbstractController
{
    // Liste de tous les utilisateurs
    #[Route('/', name: 'admin_user_index', methods: ['GET'])]
    public function index(UserRepository $repo): Response
    {
        return $this->render('admin/user/index.html.twig', [
            'users' => $repo->findBy([], ['nom' => 'ASC']),
        ]);
    }

    // Donner le rôle administrateur à un utilisateur (formulaire POST + jeton CSRF)
    #[Route('/{id}/promouvoir', name: 'admin_user_promouvoir', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function promouvoir(Request $request, User $user, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('promouvoir'.$user->getId(), $request->getPayload()->getString('_token'))) {
            $user->setRoles(['ROLE_ADMIN']);
            $em->flush();
            $this->addFlash('success', $user.' est maintenant administrateur.');
        }

        return $this->redirectToRoute('admin_user_index');
    }

    // Retirer le rôle administrateur (l'utilisateur redevient un simple utilisateur)
    #[Route('/{id}/retirer-admin', name: 'admin_user_retirer_admin', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function retirerAdmin(Request $request, User $user, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('retirer_admin'.$user->getId(), $request->getPayload()->getString('_token'))) {
            return $this->redirectToRoute('admin_user_index');
        }

        if ($user === $this->getUser()) {
            // Un admin ne peut pas retirer son propre rôle (sinon il perd l'accès à l'administration)
            $this->addFlash('danger', 'Vous ne pouvez pas retirer votre propre rôle administrateur.');
        } else {
            $user->setRoles([]); // ROLE_USER est toujours ajouté automatiquement (voir User::getRoles)
            $em->flush();
            $this->addFlash('success', $user." n'est plus administrateur.");
        }

        return $this->redirectToRoute('admin_user_index');
    }

    // Suppression d'un utilisateur (formulaire POST + jeton CSRF, comme pour les ressources)
    #[Route('/{id}/delete', name: 'admin_user_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, User $user, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete'.$user->getId(), $request->getPayload()->getString('_token'))) {
            return $this->redirectToRoute('admin_user_index');
        }

        if ($user === $this->getUser()) {
            // Un admin ne peut pas supprimer son propre compte
            $this->addFlash('danger', 'Vous ne pouvez pas supprimer votre propre compte.');
        } elseif (!$user->getReservations()->isEmpty()) {
            // On garde l'historique : un utilisateur qui a des réservations ne peut pas être supprimé
            $this->addFlash('danger', 'Impossible de supprimer : cet utilisateur a des réservations.');
        } else {
            $em->remove($user);
            $em->flush();
            $this->addFlash('success', 'Utilisateur supprimé.');
        }

        return $this->redirectToRoute('admin_user_index');
    }
}
