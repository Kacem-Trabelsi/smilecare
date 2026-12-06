# SmileCare — Application Symfony de gestion d'un Cabinet Dentaire

Application web sécurisée développée avec **Symfony 7.4 (LTS)**, **Doctrine ORM**, **Bootstrap 5** et **Chart.js** pour la gestion d'un cabinet dentaire (partie Client + Dashboard Administrateur).

## Entités métier (6 entités + `User`)
1. `User` — Authentification, rôles (`ROLE_USER` / `ROLE_SECRETAIRE` / `ROLE_DOCTEUR` / `ROLE_ADMIN`), profil utilisateur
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

## Comptes de démonstration (Local & Déploiement Vercel)

Ces comptes sont créés automatiquement par les fixtures locales (`doctrine:fixtures:load`) et au démarrage en production (`app:seed-if-empty`) :

| Rôle | Nom complet | Email | Mot de passe | Statut | Espace |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Administrateur** (`ROLE_ADMIN`) | Admin SmileCare | `admin@smilecare.fr` | `Admin1234!` | Actif | `/admin` |
| **Secrétaire médicale** (`ROLE_SECRETAIRE`) | Inès Khelifi | `secretaire@smilecare.fr` | `Secretaire1234!` | Actif | `/secretaire` |
| **Secrétaire médicale** (`ROLE_SECRETAIRE`) | Meriem Ben Salah | `sec2@smilecare.fr` | `Sec1234!` | Actif | `/secretaire` |
| **Docteur / Praticien** (`ROLE_DOCTEUR`) | Dr. Nadia Amrani | `n.amrani@smilecare.fr` | `Docteur1234!` | Actif | `/docteur` |
| **Docteur / Praticien** (`ROLE_DOCTEUR`) | Dr. Karim Mansouri | `k.mansouri@smilecare.fr` | `Docteur1234!` | Actif | `/docteur` |
| **Docteur / Praticien** (`ROLE_DOCTEUR`) | Dr. Claire Moreau | `c.moreau@smilecare.fr` | `Docteur1234!` | Actif | `/docteur` |
| **Patient** (`ROLE_USER`) | Sarah Benali | `patient@smilecare.fr` | `Patient1234!` | Actif | `/espace-client` |
| **Patient** (`ROLE_USER`) | Youssef Trabelsi | `youssef.trabelsi@exemple.fr` | `Patient1234!` | Actif | `/espace-client` |
| **Patient en attente** (`ROLE_USER`) | Amine Gharbi | `nouveau.patient@exemple.fr` | `Patient1234!` | Inactif (en attente) | À valider via `/secretaire/patients` ou `/admin/clients` |

> **Inscription avec choix de rôle (`/inscription`) :** les nouveaux comptes permettent de choisir le rôle (`Patient`, `Secrétaire médicale` ou `Docteur / Praticien`). Tout nouveau compte reste en attente de validation avant la première connexion (validation par le secrétariat pour un patient, par l'administrateur pour un compte secrétaire ou docteur).

## Installation & Démarrage (XAMPP)
```bash
composer install
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:fixtures:load --no-interaction
php -S 127.0.0.1:8000 -t public
```
