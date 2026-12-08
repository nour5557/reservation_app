<?php

namespace App\DataFixtures;

use App\Entity\Categorie;
use App\Entity\Reservation;
use App\Entity\Ressource;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(private UserPasswordHasherInterface $hasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        // --- Utilisateurs ---
        $admin = (new User())->setEmail('admin@ecole.tn')->setNom('Admin')->setPrenom('Super')
            ->setRoles(['ROLE_ADMIN']);
        $admin->setPassword($this->hasher->hashPassword($admin, 'admin123'));
        $manager->persist($admin);

        $etudiant = (new User())->setEmail('etudiant@ecole.tn')->setNom('Ben Ali')->setPrenom('Sami');
        $etudiant->setPassword($this->hasher->hashPassword($etudiant, 'user123'));
        $manager->persist($etudiant);

        $prof = (new User())->setEmail('prof@ecole.tn')->setNom('Trabelsi')->setPrenom('Leila');
        $prof->setPassword($this->hasher->hashPassword($prof, 'user123'));
        $manager->persist($prof);

        // --- Catégories ---
        $cats = [];
        foreach (['Salle de cours', 'Laboratoire', 'Matériel audiovisuel', 'Matériel informatique'] as $nom) {
            $c = (new Categorie())->setNom($nom);
            $manager->persist($c);
            $cats[] = $c;
        }

        // --- Ressources : [nom, type, capacité, index catégorie] ---
        $data = [
            ['Salle A1', Ressource::TYPE_SALLE, 30, 0],
            ['Labo Réseaux', Ressource::TYPE_SALLE, 20, 1],
            ['Amphi 1', Ressource::TYPE_SALLE, 150, 0],
            ['Projecteur Epson', Ressource::TYPE_MATERIEL, null, 2],
            ['PC portable Dell', Ressource::TYPE_MATERIEL, null, 3],
            ['Caméra Canon', Ressource::TYPE_MATERIEL, null, 2],
            // Quelques ressources en plus pour voir la pagination (10 par page)
            ['Salle B2', Ressource::TYPE_SALLE, 25, 0],
            ['Salle C3', Ressource::TYPE_SALLE, 40, 0],
            ['Labo Électronique', Ressource::TYPE_SALLE, 18, 1],
            ['Micro sans fil', Ressource::TYPE_MATERIEL, null, 2],
            ['Tablette Samsung', Ressource::TYPE_MATERIEL, null, 3],
            ['Imprimante 3D', Ressource::TYPE_MATERIEL, null, 3],
        ];
        $ressources = [];
        foreach ($data as [$nom, $type, $cap, $ci]) {
            $r = (new Ressource())->setNom($nom)->setType($type)->setCapacite($cap)
                ->setEtat(Ressource::ETAT_DISPONIBLE)->setCategorie($cats[$ci])
                ->setDescription('Ressource de démonstration');
            $manager->persist($r);
            $ressources[] = $r;
        }

        // --- Quelques réservations de démonstration ---
        $demo = [
            [$etudiant, $ressources[0], 'tomorrow 10:00', 'tomorrow 12:00', 'Révision TD réseaux', Reservation::STATUT_VALIDEE],
            [$prof, $ressources[1], '+2 days 14:00', '+2 days 17:00', 'TP administration système', Reservation::STATUT_VALIDEE],
            [$etudiant, $ressources[3], '+3 days 09:00', '+3 days 11:00', 'Soutenance projet', Reservation::STATUT_EN_ATTENTE],
        ];
        foreach ($demo as [$user, $res, $debut, $fin, $motif, $statut]) {
            $r = (new Reservation())->setUser($user)->setRessource($res)
                ->setDateDebut(new \DateTimeImmutable($debut))->setDateFin(new \DateTimeImmutable($fin))
                ->setMotif($motif)->setStatut($statut);
            $manager->persist($r);
        }

        $manager->flush();
    }
}
