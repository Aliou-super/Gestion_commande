# Gestion Commandes

Application web de gestion commerciale développée avec **Laravel 12**, **MySQL/MariaDB**, **Blade**, **Bootstrap 5** et **Eloquent ORM**, dans le cadre de l'exercice pratique n°04.

Elle couvre l'ensemble du cycle de vente : catalogue produits et catégories, fiches clients, commandes multi-produits, paiements et remboursements, mouvements de stock, tableau de bord et facturation.

---

## Sommaire

- [Fonctionnalités](#fonctionnalités)
- [Stack technique](#stack-technique)
- [Prérequis](#prérequis)
- [Installation](#installation)
- [Comptes de démonstration](#comptes-de-démonstration)
- [Scénario de démonstration](#scénario-de-démonstration)
- [Règles métier](#règles-métier)
- [Rôles et sécurité](#rôles-et-sécurité)
- [Structure du projet](#structure-du-projet)
- [Tests automatisés](#tests-automatisés)
- [Documentation de conception](#documentation-de-conception)
- [Images et crédits](#images-et-crédits)

---

## Fonctionnalités

### Authentification et comptes

- Inscription, connexion, déconnexion.
- Page profil : modification du nom, de l'e-mail et de l'avatar, changement de mot de passe.
- Réinitialisation du mot de passe par e-mail (lien signé, mail journalisé en local).
- Deux rôles : `admin` et `user`.
- Redirection vers la page demandée après connexion (`intended`).
- Comptes désactivables (`is_active`) ; un compte suspendu ne peut pas se connecter.

### Catalogue

- Produits : référence, désignation, prix de vente, prix d'achat, stock, seuil d'alerte, image, catégories multiples, description.
- Catégories : nom, couleur, description, état actif.
- Archivage logique des produits et clients utilisés (aucune perte d'historique).
- Images par défaut locales lorsque l'utilisateur n'en fournit pas.

### Clients

- Fiche complète : code, nom, société, e-mail, téléphone, adresse, ville, notes, image, état.
- Historique des commandes par client.

### Commandes

- Commande composée de **plusieurs produits** avec quantités.
- Prix et libellés **figés** dans `order_items` au moment de l'enregistrement.
- Remise et frais/taxe au niveau de la commande.
- Cycle de vie : `pending` → `confirmed` → `preparing` → `shipped` → `delivered`, plus `cancelled` et `refunded`.
- Historique des changements de statut (`order_status_histories`).
- Facture imprimable.

### Paiements

- Paiements partiels ou complets, jamais supérieurs au montant dû.
- Remboursements plafonnés au net réellement encaissé.
- Paiements immuables : type `payment` ou `refund`, statut `completed` / `cancelled`.
- Mise à jour automatique du statut de paiement de la commande (`unpaid`, `partial`, `paid`, `refunded`).

### Stock

- Stock physique courant par produit.
- Mouvements tracés : entrée, sortie, ajustement d'inventaire.
- Réservation du stock **uniquement à la confirmation** d'une commande.
- Restitution automatique du stock à l'annulation.
- Blocage de toute validation si le stock est insuffisant, avec rollback complet de la transaction.
- Alertes de stock bas sur le tableau de bord.

### Tableau de bord

- Chiffre d'affaires, montants encaissés et restant dû.
- Nombre de commandes par statut, produits en alerte.
- Graphiques (Chart.js local) et dernières commandes.

---

## Stack technique

| Élément | Version / choix |
|---|---|
| Langage | PHP 8.2+ |
| Framework | Laravel 12 |
| Base de données | MySQL 8 / MariaDB 10.4+ |
| ORM | Eloquent |
| Vues | Blade |
| CSS / UI | Bootstrap 5, Bootstrap Icons (fichiers locaux) |
| Graphiques | Chart.js (fichier local) |
| Tests | PHPUnit 11, base SQLite en mémoire |
| Devise | EUR, locale `fr`, fuseau `Europe/Paris` |

Les assets front (Bootstrap, Bootstrap Icons, Chart.js) sont servis **localement** depuis `public/vendor` : l'application ne dépend d'aucun CDN à l'exécution.

---

## Prérequis

- PHP **8.2** ou supérieur avec les extensions `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `xml`, `ctype`, `json`, `bcmath`.
- Composer 2.
- MySQL 8 ou MariaDB 10.4+.
- Node.js n'est **pas** nécessaire : les assets sont déjà compilés et stockés dans `public/`.

---

## Installation

### 1. Récupérer le projet et les dépendances

```bash
composer install
```

### 2. Configurer l'environnement

```bash
copy .env.example .env      # Windows
# cp .env.example .env      # Linux / macOS

php artisan key:generate
```

Vérifier ensuite dans `.env` la connexion à la base :

```dotenv
APP_NAME="Gestion Commandes"
APP_URL=http://127.0.0.1:8000
APP_LOCALE=fr
APP_TIMEZONE=Europe/Paris
APP_CURRENCY=EUR

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=gestion_commandes
DB_USERNAME=root
DB_PASSWORD=
```

### 3. Créer la base de données

```sql
CREATE DATABASE gestion_commandes CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 4. Migrer et peupler les données de démonstration

```bash
php artisan migrate:fresh --seed
```

Cette commande crée le schéma complet puis injecte :

- 2 utilisateurs (admin + user),
- 5 catégories,
- 12 produits avec historique de stock initial,
- 8 clients,
- 10 commandes couvrant tous les statuts,
- 8 paiements / remboursements,
- 32 mouvements de stock.

### 5. Lancer l'application

```bash
php artisan serve
```

L'application est disponible sur **http://127.0.0.1:8000**.

> En cas de configuration mise en cache : `php artisan config:clear && php artisan view:clear`.

---

## Comptes de démonstration

| Rôle | E-mail | Mot de passe | Accès |
|---|---|---|---|
| **Administrateur** | `admin@example.com` | `Admin@1234` | Lecture + toutes les écritures, validation, paiements, stock |
| **Utilisateur** | `user@example.com` | `User@1234` | Lecture seule (consultation, facture) |

Le compte administrateur peut créer d'autres utilisateurs via l'inscription ; les nouveaux inscrits ont le rôle `user` par défaut.

### Réinitialisation du mot de passe

Le mailer est configuré sur `log` en local. Après une demande de réinitialisation :

1. ouvrir `storage/logs/laravel.log` ;
2. y copier le lien généré ;
3. définir un nouveau mot de passe.

---

## Scénario de démonstration

1. **Connexion admin** avec `admin@example.com` / `Admin@1234`.
2. **Tableau de bord** : observer le chiffre d'affaires, les encaissements, les commandes par statut et les alertes de stock.
3. **Catalogue** : consulter un produit, modifier son prix. Créer une catégorie, y rattacher un produit.
4. **Clients** : créer un client, consulter son historique.
5. **Nouvelle commande** :
   - choisir un client ;
   - ajouter plusieurs produits avec quantités ;
   - vérifier le calcul en direct (sous-total, remise, taxe, total) ;
   - enregistrer : la commande est en `pending`, le stock n'est pas encore touché.
6. **Validation** : cliquer sur « Confirmer ». Le stock est réservé. Tenter de confirmer une commande dont la quantité dépasse le stock : l'opération est refusée et intégralement annulée.
7. **Paiement partiel** : enregistrer 50 % du total. Le statut de paiement passe à `partial`.
8. **Paiement complémentaire** : solder la commande. Le statut passe à `paid`.
9. **Avancement** : `preparing` → `shipped` → `delivered`.
10. **Facture** : ouvrir la facture imprimable et tester l'impression navigateur.
11. **Remboursement** : sur une commande livrée, émettre un remboursement partiel ou total.
12. **Analyse** : afficher les paiements, les remboursements et les mouvements de stock filtrés par produit.
13. **Annulation** : annuler une commande confirmée ; le stock est restitué et l'historique conservé. Si un paiement a été encaissé, cocher le remboursement.
14. **Déconnexion**, puis reconnexion avec `user@example.com` / `User@1234` : vérifier que les pages de lecture restent accessibles, mais que les formulaires d'administration renvoient **403**.

---

## Règles métier

### Commandes

- Une commande contient au moins **une ligne produit** ; un même produit ne peut apparaître qu'une fois (les quantités sont additionnées).
- Les prix et désignations sont **copiés** dans `order_items` : une modification ultérieure du produit ne change pas l'historique.
- Une commande en `pending` est modifiable et supprimable tant qu'aucun paiement n'existe.
- La **confirmation** réserve le stock. Si un seul produit est insuffisant, toute l'opération est annulée (transaction SQL).
- L'**annulation** restitue le stock déjà réservé et conserve les lignes, paiements et historiques.
- Une commande annulée n'est jamais supprimée.

### Stock

- Le stock ne peut jamais devenir négatif.
- Chaque mouvement enregistre `stock_before`, `stock_after`, le type, la quantité signée, le motif, l'auteur et éventuellement la commande liée.
- Types : `in` (entrée), `out` (sortie), `adjustment` (inventaire, quantité absolue) et `return` (restitution automatique lors d'une annulation).

### Paiements

- Un paiement n'est accepté que sur une commande `confirmed`, `preparing`, `shipped` ou `delivered`.
- Le montant ne peut jamais dépasser le **restant dû**.
- Un remboursement ne peut jamais dépasser le **net encaissé** (paiements − remboursements).
- Un remboursement direct n'est autorisé que sur une commande `delivered` ou `cancelled`.
- L'annulation d'une commande déjà payée exige le remboursement du montant encaissé.

---

## Rôles et sécurité

- Middleware `admin` (`EnsureUserIsAdmin`) sur toutes les routes d'écriture.
- Les routes de lecture sont accessibles à tout utilisateur authentifié.
- Form Requests pour chaque formulaire : validation centralisée et messages en français.
- Protection CSRF, hachage `bcrypt`, échappement Blade systématique.
- Vérification de l'état du compte à la connexion.
- Images uploadées limitées et stockées sous `public/images` ; les images par défaut ne sont jamais supprimées.

---

## Structure du projet

```
app/
├── Enums/                 # Statuts, rôles, types de paiement et de mouvement
├── Http/
│   ├── Controllers/       # Contrôleurs fins (Auth, CRUD, Dashboard…)
│   ├── Middleware/        # EnsureUserIsAdmin
│   └── Requests/          # Validation des formulaires
├── Models/                # Modèles Eloquent et relations
├── Providers/             # Directives Blade, service container
├── Services/              # OrderService, PaymentService, StockService, DashboardService
└── Support/               # Money, ReferenceGenerator, ImageUploader

database/
├── factories/             # Données de test
├── migrations/            # Schéma complet
└── seeders/               # Jeu de données de démonstration

docs/
├── DOCUMENT_DE_CONCEPTION.md  # MCD, MLD, schéma relationnel
├── DOCUMENTATION.md           # Fonctionnement et règles métier
└── DEMONSTRATION.md           # Scénario de démonstration

resources/views/
├── auth/                  # Connexion, inscription, mot de passe
├── categories/ clients/ products/ orders/ payments/ stock/
├── dashboard.blade.php
├── profile/
└── layouts/               # Layouts app et guest

public/
├── css/ js/               # Styles et scripts applicatifs
├── images/defaults/       # Images par défaut locales + CREDITS.md
└── vendor/                # Bootstrap, Bootstrap Icons, Chart.js (locaux)

tests/Feature/             # Auth, autorisations, CRUD, commandes, paiements, stock
```

---

## Tests automatisés

La suite s'exécute sur **SQLite en mémoire** (voir `phpunit.xml`), indépendamment de la base de développement.

```bash
php artisan test
```

Résultat attendu :

```
Tests:  45 passed (207 assertions)
```

Fichiers couverts :

| Fichier | Contenu |
|---|---|
| `AuthenticationTest` | Inscription, connexion, déconnexion, profil, réinitialisation |
| `AuthorizationTest` | Lecture autorisée, écriture réservée aux admins (403) |
| `CatalogCrudTest` | CRUD catégories, produits, clients, archivage |
| `OrderWorkflowTest` | Commande multi-produits, stock, annulation, cycle complet |
| `PaymentTest` | Paiements partiels/complets, plafonds, remboursements |
| `StockMovementTest` | Entrées, sorties, ajustements, filtre par produit |

---

## Livrables du projet

L'énoncé demande **six livrables**. Ils sont tous présents dans le projet :

| # | Livrable | Emplacement |
|---|---|---|
| 1 | Document de conception : MCD, MLD et schéma relationnel | `docs/DOCUMENT_DE_CONCEPTION.md` |
| 2 | Scripts SQL ou migrations : structure complète de la base | `database/migrations/` et `database/schema.sql` |
| 3 | Code source : projet Laravel organisé en MVC | `app/`, `resources/views/`, `routes/web.php` |
| 4 | Application fonctionnelle : produits, clients, commandes, paiements, stocks | `http://127.0.0.1:8000` après `php artisan migrate:fresh --seed` |
| 5 | Documentation : fonctionnement et principales règles métier | `docs/DOCUMENTATION.md` |
| 6 | Démonstration : scénario complet, de la commande à la livraison | `docs/DEMONSTRATION.md` |

Chaque document est disponible en Markdown (source), HTML (consultation) et PDF (impression) :

| Document | Markdown | HTML | PDF |
|---|---|---|---|
| 1. Document de conception | `docs/DOCUMENT_DE_CONCEPTION.md` | `docs/DOCUMENT_DE_CONCEPTION.html` | `docs/DOCUMENT_DE_CONCEPTION.pdf` |
| 5. Documentation | `docs/DOCUMENTATION.md` | `docs/DOCUMENTATION.html` | `docs/DOCUMENTATION.pdf` |
| 6. Démonstration | `docs/DEMONSTRATION.md` | `docs/DEMONSTRATION.html` | `docs/DEMONSTRATION.pdf` |

La page **`docs/index.html`** centralise les liens et un MCD statique est fourni dans `docs/assets/mcd.svg`.

L'export SQL du schéma complet se trouve dans **`database/schema.sql`** (structure MySQL/MariaDB, sans données).

---

## Images et crédits

Toutes les images par défaut sont stockées **localement** dans `public/images/defaults` :

| Usage | Fichier |
|---|---|
| Avatar utilisateur | `avatar.png` |
| Image client | `client-default.jpg` |
| Image produit | `product-default.jpg` |
| Bannière d'accueil | `hero.jpg` |
| Logo / favicon | `logo.svg` / `public/favicon.svg` |

Les sources et licences sont détaillées dans **`public/images/defaults/CREDITS.md`** (photos Picsum/Unsplash, logo original).

---

## Licence

Projet pédagogique — exercice pratique n°04. Code fourni à titre de démonstration.
