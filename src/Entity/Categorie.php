<?php

namespace App\Entity;

use App\Repository\CategorieRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

// ENTITÉ CATÉGORIE : regroupe les ressources (ex : Salles, Informatique...). Gérée par CategorieController.
#[ORM\Entity(repositoryClass: CategorieRepository::class)]
class Categorie
{
    // Identifiant (clé primaire auto-incrémentée)
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // Nom de la catégorie
    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Le nom est obligatoire.')]
    private ?string $nom = null;

    // Relation OneToMany : une catégorie a plusieurs ressources
    /** @var Collection<int, Ressource> */
    #[ORM\OneToMany(targetEntity: Ressource::class, mappedBy: 'categorie')]
    private Collection $ressources;

    // Constructeur : initialise la liste des ressources
    public function __construct()
    {
        $this->ressources = new ArrayCollection();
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

    // Liste des ressources de cette catégorie (sert à bloquer la suppression si non vide)
    /** @return Collection<int, Ressource> */
    public function getRessources(): Collection
    {
        return $this->ressources;
    }

    // Texte affiché dans les listes déroulantes des formulaires
    public function __toString(): string
    {
        return (string) $this->nom;
    }
}
