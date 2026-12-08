<?php

namespace App\Tests\Controller;

use App\Repository\UserRepository;
use App\Tests\DatabaseTrait;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

// Tests fonctionnels : on simule un navigateur qui visite les pages de l'application
class PagesTest extends WebTestCase
{
    use DatabaseTrait;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->loadFixtures($this->resetDatabase());
    }

    // Connecte le client avec un compte des fixtures (sans passer par le formulaire)
    private function seConnecter(string $email): void
    {
        $user = static::getContainer()->get(UserRepository::class)->findOneBy(['email' => $email]);
        $this->client->loginUser($user);
    }

    public function testAccueilEstPublique(): void
    {
        $this->client->request('GET', '/');
        $this->assertResponseIsSuccessful();
    }

    public function testListeRessourcesDemandeUneConnexion(): void
    {
        $this->client->request('GET', '/ressource/');
        $this->assertResponseRedirects('/login');
    }

    public function testListeRessourcesPourUnUtilisateurConnecte(): void
    {
        $this->seConnecter('etudiant@ecole.tn');
        $this->client->request('GET', '/ressource/');

        $this->assertResponseStatusCodeSame(200);
        $this->assertSelectorTextContains('h1', 'Ressources');
    }

    public function testPaginationEtRecherche(): void
    {
        $this->seConnecter('etudiant@ecole.tn');

        // Les fixtures contiennent 12 ressources : 10 sur la page 1, 2 sur la page 2
        $crawler = $this->client->request('GET', '/ressource/');
        $this->assertCount(10, $crawler->filter('tbody tr'));
        $crawler = $this->client->request('GET', '/ressource/?page=2');
        $this->assertCount(2, $crawler->filter('tbody tr'));

        // La recherche filtre par nom, et les liens de pagination gardent ?q=
        $crawler = $this->client->request('GET', '/ressource/?q=Salle');
        $this->assertCount(3, $crawler->filter('tbody tr')); // Salle A1, B2, C3
        $this->assertSelectorNotExists('.pagination');        // une seule page : pas de pagination
    }

    public function testAdminRedirigeLesVisiteursVersLaConnexion(): void
    {
        $this->client->request('GET', '/admin/user/');
        $this->assertResponseRedirects('/login');
    }

    public function testAdminInterditAuxSimplesUtilisateurs(): void
    {
        $this->seConnecter('etudiant@ecole.tn');
        $this->client->request('GET', '/admin/user/');
        $this->assertResponseStatusCodeSame(403);
    }

    public function testAdminPeutPromouvoirPuisRetirerUnAdmin(): void
    {
        $this->seConnecter('admin@ecole.tn');
        $crawler = $this->client->request('GET', '/admin/user/');
        $this->assertResponseIsSuccessful();

        // Clic sur « Promouvoir admin » sur la ligne de l'étudiant
        $ligne = $crawler->filter('tr:contains("etudiant@ecole.tn")');
        $this->client->submit($ligne->selectButton('Promouvoir admin')->form());
        $this->assertResponseRedirects('/admin/user/');
        $this->assertContains('ROLE_ADMIN', $this->trouverEtudiant()->getRoles());

        // Puis clic sur « Retirer admin » sur la même ligne
        $crawler = $this->client->followRedirect();
        $ligne = $crawler->filter('tr:contains("etudiant@ecole.tn")');
        $this->client->submit($ligne->selectButton('Retirer admin')->form());
        $this->assertNotContains('ROLE_ADMIN', $this->trouverEtudiant()->getRoles());
    }

    public function testPromotionRefuseeSansJetonCsrf(): void
    {
        $this->seConnecter('admin@ecole.tn');
        $id = $this->trouverEtudiant()->getId();

        $this->client->request('POST', '/admin/user/'.$id.'/promouvoir', ['_token' => 'faux']);
        $this->assertNotContains('ROLE_ADMIN', $this->trouverEtudiant()->getRoles());
    }

    private function trouverEtudiant(): \App\Entity\User
    {
        $repo = static::getContainer()->get(UserRepository::class);
        static::getContainer()->get('doctrine')->getManager()->clear(); // relire depuis la base

        return $repo->findOneBy(['email' => 'etudiant@ecole.tn']);
    }
}
