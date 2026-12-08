<?php

namespace App\Tests\Repository;

use App\Entity\Categorie;
use App\Entity\Reservation;
use App\Entity\Ressource;
use App\Entity\User;
use App\Repository\ReservationRepository;
use App\Tests\DatabaseTrait;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

// Teste la détection des conflits de créneaux (ReservationRepository::hasConflict)
class ReservationRepositoryTest extends KernelTestCase
{
    use DatabaseTrait;

    private ReservationRepository $repo;
    private Ressource $salle;
    private Ressource $autreSalle;
    private Reservation $existante;

    protected function setUp(): void
    {
        self::bootKernel();
        $em = $this->resetDatabase();

        $categorie = (new Categorie())->setNom('Salle de cours');
        $user = (new User())->setEmail('test@ecole.tn')->setNom('Test')->setPrenom('Toto')->setPassword('x');
        $this->salle = (new Ressource())->setNom('Salle A1')->setType(Ressource::TYPE_SALLE)
            ->setEtat(Ressource::ETAT_DISPONIBLE)->setCategorie($categorie);
        $this->autreSalle = (new Ressource())->setNom('Salle B2')->setType(Ressource::TYPE_SALLE)
            ->setEtat(Ressource::ETAT_DISPONIBLE)->setCategorie($categorie);

        // Réservation existante : Salle A1, de 10h à 12h
        $this->existante = (new Reservation())->setUser($user)->setRessource($this->salle)
            ->setDateDebut($this->heure(10))->setDateFin($this->heure(12))
            ->setMotif('Cours')->setStatut(Reservation::STATUT_VALIDEE);

        foreach ([$categorie, $user, $this->salle, $this->autreSalle, $this->existante] as $objet) {
            $em->persist($objet);
        }
        $em->flush();

        $this->repo = $em->getRepository(Reservation::class);
    }

    // Petite aide : demain à l'heure donnée
    private function heure(int $h, int $min = 0): \DateTimeImmutable
    {
        return (new \DateTimeImmutable('tomorrow'))->setTime($h, $min);
    }

    public function testCreneauQuiChevaucheEstEnConflit(): void
    {
        // 11h → 13h chevauche 10h → 12h
        $this->assertTrue($this->repo->hasConflict($this->salle, $this->heure(11), $this->heure(13)));
        // 10h30 → 11h30 est complètement dedans
        $this->assertTrue($this->repo->hasConflict($this->salle, $this->heure(10, 30), $this->heure(11, 30)));
        // 9h → 13h englobe la réservation existante
        $this->assertTrue($this->repo->hasConflict($this->salle, $this->heure(9), $this->heure(13)));
    }

    public function testCreneauxQuiSeSuiventNeSontPasEnConflit(): void
    {
        // 12h → 14h commence exactement quand l'autre finit : pas de conflit
        $this->assertFalse($this->repo->hasConflict($this->salle, $this->heure(12), $this->heure(14)));
        // 8h → 10h finit exactement quand l'autre commence : pas de conflit
        $this->assertFalse($this->repo->hasConflict($this->salle, $this->heure(8), $this->heure(10)));
    }

    public function testAutreRessourceNestPasEnConflit(): void
    {
        $this->assertFalse($this->repo->hasConflict($this->autreSalle, $this->heure(10), $this->heure(12)));
    }

    public function testReservationRefuseeOuAnnuleeNeBloquePas(): void
    {
        $this->existante->setStatut(Reservation::STATUT_REFUSEE);
        static::getContainer()->get('doctrine')->getManager()->flush();

        $this->assertFalse($this->repo->hasConflict($this->salle, $this->heure(10), $this->heure(12)));
    }

    public function testOnIgnoreLaReservationElleMeme(): void
    {
        // Utilisé par l'admin lors de la validation : la réservation ne doit pas être en conflit avec elle-même
        $this->assertFalse($this->repo->hasConflict($this->salle, $this->heure(10), $this->heure(12), $this->existante->getId()));
    }
}
