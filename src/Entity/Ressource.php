<?php

namespace App\Entity;

use App\Repository\RessourceRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

// ENTITÉ RESSOURCE : une salle ou un matériel qu'on peut réserver. Gérée par RessourceController.
#[ORM\Entity(repositoryClass: RessourceRepository::class)]
class Ressource
{
    // Types possibles d'une ressource
    public const TYPE_SALLE = 'salle';
    public const TYPE_MATERIEL = 'materiel';

    // États possibles (une ressource en maintenance ne peut pas être validée en réservation)
    public const ETAT_DISPONIBLE = 'disponible';
    public const ETAT_MAINTENANCE = 'maintenance';

    // Identifiant (clé primaire)
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // Nom de la ressource 
    #[ORM\Column(length: 150)]
    #[Assert\NotBlank(message: 'Le nom est obligatoire.')]
    private ?string $nom = null;

    // Type : salle ou matériel
    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: [self::TYPE_SALLE, self::TYPE_MATERIEL], message: 'Type invalide.')]
    private ?string $type = self::TYPE_SALLE;

    // Capacité (nombre de places, optionnel, >= 0)
    #[ORM\Column(nullable: true)]
    #[Assert\PositiveOrZero(message: 'La capacité doit être positive.')]
    private ?int $capacite = null;

    // Description (optionnelle)
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    // État : disponible ou maintenance
    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: [self::ETAT_DISPONIBLE, self::ETAT_MAINTENANCE], message: 'État invalide.')]
    private ?string $etat = self::ETAT_DISPONIBLE;

    // Relation ManyToOne : chaque ressource appartient à une catégorie
    #[ORM\ManyToOne(inversedBy: 'ressources')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Choisissez une catégorie.')]
    private ?Categorie $categorie = null;

    // Relation OneToMany : une ressource a plusieurs réservations
    /** @var Collection<int, Reservation> */
    #[ORM\OneToMany(targetEntity: Reservation::class, mappedBy: 'ressource')]
    private Collection $reservations;

    // Constructeur : initialise la liste des réservations
    public function __construct()
    {
        $this->reservations = new ArrayCollection();
    }

    // Getters / setters
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = $nom;

        return $this;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(string $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getCapacite(): ?int
    {
        return $this->capacite;
    }

    public function setCapacite(?int $capacite): static
    {
        $this->capacite = $capacite;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getEtat(): ?string
    {
        return $this->etat;
    }

    public function setEtat(string $etat): static
    {
        $this->etat = $etat;

        return $this;
    }

    public function getCategorie(): ?Categorie
    {
        return $this->categorie;
    }

    public function setCategorie(?Categorie $categorie): static
    {
        $this->categorie = $categorie;

        return $this;
    }

    // Réservations de cette ressource (sert à bloquer la suppression si non vide)
    /** @return Collection<int, Reservation> */
    public function getReservations(): Collection
    {
        return $this->reservations;
    }

    // Texte affiché dans les listes déroulantes (ex : formulaire de réservation)
    public function __toString(): string
    {
        return (string) $this->nom;
    }
}
