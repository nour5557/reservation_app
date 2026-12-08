# Application de réservation de salles et de matériel (Symfony)

Application Symfony 7.4 pour réserver des salles et du matériel dans une école.

## Fonctionnalités
- Inscription, connexion, déconnexion (rôles `ROLE_USER` et `ROLE_ADMIN`)
- CRUD des catégories et des ressources (admin) + recherche par nom et pagination (10 par page)
- Demande de réservation avec validation (dates dans le futur, fin après début)
- Détection des conflits de créneaux
- Validation / refus par l'admin (+ email), annulation par l'utilisateur
- Gestion des utilisateurs (admin) : promouvoir / retirer le rôle admin, supprimer
- Calendrier (FullCalendar) et dashboard de statistiques (Chart.js)
- Tests automatisés (PHPUnit)

## Installation (PHP 8.2+, Composer, MySQL démarré)

1. Récupérer le projet et installer les dépendances :
   ```bash
   git clone <url-du-depot> reservation_app
   cd reservation_app
   composer install
   ```
2. Créer `.env.local` à partir de `.env.local.example` et adapter `DATABASE_URL`
   (utilisateur, mot de passe, port de MySQL).
3. Créer la base, les tables et charger les données de démonstration :
   ```bash
   php bin/console doctrine:database:create
   php bin/console doctrine:migrations:migrate
   php bin/console doctrine:fixtures:load
   ```
   ⚠️ `doctrine:fixtures:load` **vide la base** avant de la remplir.
4. Lancer le serveur :
   ```bash
   symfony server:start
   ```
   puis ouvrir https://127.0.0.1:8000
   (sans Symfony CLI : `php -S 127.0.0.1:8000 -t public`).

## Données de démonstration (fixtures)
Le fichier `src/DataFixtures/AppFixtures.php` crée 3 comptes (mots de passe hachés),
4 catégories, 12 ressources et quelques réservations.

## Comptes de test
| Rôle | Email | Mot de passe |
|---|---|---|
| Admin | admin@ecole.tn | admin123 |
| Utilisateur | etudiant@ecole.tn | user123 |
| Utilisateur | prof@ecole.tn | user123 |

## Tests
Les tests utilisent une base **SQLite** (`var/test.db`, configurée dans `.env.test`) :
pas besoin de MySQL, les tables et les données sont recréées avant chaque test.
```bash
php bin/phpunit
```
- `tests/Entity/UserTest.php` : test unitaire des rôles
- `tests/Repository/ReservationRepositoryTest.php` : détection des conflits de créneaux
- `tests/Controller/PagesTest.php` : pages (connexion obligatoire, accès admin interdit
  aux utilisateurs, pagination + recherche, promouvoir / retirer admin)

## Structure
```
config/packages/   security.yaml, twig.yaml
src/Entity/        User, Categorie, Ressource, Reservation
src/Repository/    requêtes (hasConflict, search avec pagination)
src/Form/          formulaires
src/Controller/    Home, Security, Registration, Categorie, Ressource,
                   Reservation, Calendrier, Admin/ReservationAdmin,
                   Admin/UserAdmin, Admin/Dashboard
src/DataFixtures/  AppFixtures (admin, utilisateurs, ressources, réservations)
templates/         Twig (Bootstrap 5)
tests/             tests PHPUnit
```

## Dépannage
- `Unknown database` : lancer `doctrine:database:create`.
- `Connection refused` : démarrer MySQL (XAMPP / WAMP).
- Une table manque ou une colonne est inconnue : relancer `doctrine:migrations:migrate`
  (si besoin : `doctrine:schema:drop --force --full-database` puis `migrate` et `fixtures:load`).
- Pour les tests, l'extension PHP `pdo_sqlite` doit être activée (`php -m` pour vérifier).
- Voir les routes : `php bin/console debug:router`.
