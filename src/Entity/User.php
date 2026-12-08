<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

// ENTITÉ UTILISATEUR (table app_user) : sert à la connexion (email + mot de passe) et aux rôles. Email unique.
#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'app_user')]
#[UniqueEntity(fields: ['email'], message: 'Cet email est déjà utilisé.')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    // Identifiant (clé primaire)
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // Email = identifiant de connexion (unique et valide)
    #[ORM\Column(length: 180, unique: true)]
    #[Assert\NotBlank(message: "L'email est obligatoire.")]
    #[Assert\Email(message: 'Email invalide.')]
    private ?string $email = null;

    // Rôles (ROLE_USER, ROLE_ADMIN)
    /** @var list<string> */
    #[ORM\Column]
    private array $roles = [];

    // Mot de passe haché (jamais en clair)
    #[ORM\Column]
    private ?string $password = null;

    // Nom et prénom
    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Le nom est obligatoire.')]
    private ?string $nom = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Le prénom est obligatoire.')]
    private ?string $prenom = null;

    // Relation OneToMany : un utilisateur a plusieurs réservations
    /** @var Collection<int, Reservation> */
    #[ORM\OneToMany(targetEntity: Reservation::class, mappedBy: 'user')]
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

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    // Sécurité : l'email sert d'identifiant pour se connecter
    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    // Sécurité : rôles de l'utilisateur (ROLE_USER est toujours ajouté)
    /** @return list<string> */
    public function getRoles(): array
    {
        $roles = $this->roles;
        $roles[] = 'ROLE_USER';

        return array_values(array_unique($roles));
    }

    /** @param list<string> $roles */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    // Sécurité : mot de passe haché
    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    // Sécurité : effacer les données sensibles temporaires (rien à faire ici)
    public function eraseCredentials(): void
    {
    }

    // Nom / prénom
    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = $nom;

        return $this;
    }

    public function getPrenom(): ?string
    {
        return $this->prenom;
    }

    public function setPrenom(string $prenom): static
    {
        $this->prenom = $prenom;

        return $this;
    }

    // Réservations de l'utilisateur (sert à bloquer la suppression si non vide)
    /** @return Collection<int, Reservation> */
    public function getReservations(): Collection
    {
        return $this->reservations;
    }

    // Affichage « Prénom Nom »
    public function __toString(): string
    {
        return $this->prenom.' '.$this->nom;
    }
}
