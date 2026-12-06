# SmileCare — Application Symfony de gestion d'un Cabinet Dentaire

Application web sécurisée développée avec **Symfony 7.4 (LTS)**, **Doctrine ORM**, **Bootstrap 5** et **Chart.js** pour la gestion d'un cabinet dentaire (partie Client + Dashboard Administrateur).

## Entités métier (6 entités + `User`)
1. `User` — Authentification, rôles (`ROLE_USER` / `ROLE_ADMIN`), profil patient
2. `CategorieSoin` — Pôles de spécialité (CRUD Admin)
3. `Service` — Soins dentaires avec **upload d'image obligatoire et sécurisé** (CRUD Admin + catalogue filtrable client)
4. `Praticien` — Chirurgiens-dentistes & spécialistes (CRUD Admin + page Équipe)
5. `RendezVous` — Réservations directes ou via le **panier de soins** (CRUD Admin + espace patient)
6. `Facture` — Facturation liée aux rendez-vous et paiement en ligne (CRUD Admin + espace patient)
7. `Avis` — Avis vérifiés des patients sur les soins avec modération (CRUD client & Admin)

## Sécurité implémentée (Front & Back)
- **XSS** : Échappement automatique Twig (`|e` / aucun `|raw`), en-têtes `Content-Security-Policy` et `X-XSS-Protection` via `SecurityHeadersSubscriber`.
- **SQL Injection** : Requêtes 100 % via Doctrine ORM / QueryBuilder paramétré (`setParameter`).
- **CSRF** : Protection active sur tous les formulaires Symfony et sur toutes les actions `POST` sensibles (connexion, déconnexion, panier, suppression, changement de statut).
- **Contrôle d'accès & Anti-IDOR** : `#[IsGranted('ROLE_ADMIN')]` sur `/admin`, `#[IsGranted('ROLE_USER')]` sur `/espace-client`, vérification d'appartenance avant annulation/paiement/édition.
- **Upload sécurisé** : Vérification du type MIME réel (`JPG`, `PNG`, `WEBP`), taille max 2 Mo, renommage aléatoire via `random_bytes()`, et protection contre le Path Traversal (`basename()`).

## Comptes de démonstration (Fixtures)
- **Administrateur** : `admin@smilecare.fr` / `Admin1234!`
- **Secrétaire médicale** : `secretaire@smilecare.fr` / `Secretaire1234!`
- **Docteur / Praticien** : `n.amrani@smilecare.fr`, `k.mansouri@smilecare.fr` ou `c.moreau@smilecare.fr` / `Docteur1234!`
- **Patient validé** : `patient@smilecare.fr` / `Patient1234!`
- **Patient en attente de validation secrétaire** : `nouveau.patient@exemple.fr` / `Patient1234!`

## Installation & Démarrage (XAMPP)
```bash
composer install
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:fixtures:load --no-interaction
php -S 127.0.0.1:8000 -t public
```
