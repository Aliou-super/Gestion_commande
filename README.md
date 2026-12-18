# Gestion Commandes

Application web de gestion commerciale développée avec **Laravel 12**, **MySQL/MariaDB**, **Blade**, **Bootstrap 5** et **Eloquent ORM**, dans le cadre de l'exercice pratique n°04.

L'application distingue deux espaces complémentaires : le **client** parcourt le catalogue, compose son panier, passe ses commandes et effectue ses paiements ; le **fournisseur** (administrateur) gère le catalogue, le stock, valide et livre les commandes. Le tout couvre le cycle de vente complet : produits et catégories, fiches clients, commandes multi-produits, paiements et remboursements, mouvements de stock, tableau de bord et facturation.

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
- Deux rôles : `admin` (fournisseur) et `user` (client).
- Redirection vers la page demandée après connexion (`intended`).
- Comptes désactivables (`is_active`) ; un compte suspendu ne peut pas se connecter.
- Création automatique de la fiche client à l'inscription, puis synchronisation du nom et de l'e-mail.

### Espace client

- Catalogue consultable par catégorie, avec recherche et fiches produit.
- Panier en session : ajout, modification des quantités, suppression, total recalculé.
- Transformation du panier en commande `pending` avec prix figés.
- Suivi de ses seules commandes, de leurs statuts et de leurs factures.
- Paiement partiel ou complet de ses commandes confirmées, historique dans **Mes paiements**.
- Annulation possible tant que la commande est encore en attente.
- Mise à jour autonome des coordonnées de livraison et du profil.

### Catalogue

- Produits : référence, désignation, prix de vente, prix d'achat, stock, seuil d'alerte, image, catégories multiples, description.
- Catégories : nom, couleur, description, état actif.
- Archivage logique des produits et clients utilisés (aucune perte d'historique).
- Images par défaut locales lorsque l'utilisateur n'en fournit pas.

### Clients

- Fiche complète : code, nom, société, e-mail, téléphone, adresse, ville, notes, image, état.
- Fiche créée automatiquement à l'inscription et liée au compte (`clients.user_id`).
- Le client modifie lui-même ses coordonnées depuis son profil.
- Le fournisseur consulte les fiches et peut supprimer un client sans commande ; il ne crée ni ne modifie les informations client.
- Historique des commandes par client.

### Commandes

- Commande composée de **plusieurs produits** avec quantités, créée par le client depuis son panier.
- Prix et libellés **figés** dans `order_items` au moment de l'enregistrement.
- Remise et frais/taxe au niveau de la commande.
- Cycle de vie : `pending` → `confirmed` → `preparing` → `shipped` → `delivered`, plus `cancelled` et `refunded`.
- Validation, préparation, expédition, livraison et annulation réservées au fournisseur ; aucune création ni modification manuelle côté admin.
- Historique des changements de statut (`order_status_histories`).
- Facture imprimable accessible au client propriétaire et au fournisseur.

### Paiements

- Paiements partiels ou complets effectués par le client sur ses commandes confirmées, jamais supérieurs au montant dû.
- Remboursements plafonnés au net réellement encaissé, enregistrés par le fournisseur.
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

- **Fournisseur** : chiffre d'affaires, montants encaissés et restant dû, commandes par statut, produits en alerte, graphiques (Chart.js local) et dernières commandes.
- **Client** : nombre de commandes, total payé, reste à payer, commandes livrées, derniers paiements et suggestions issues du catalogue.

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
| Devise | FCFA (XOF), locale `fr`, fuseau `Europe/Paris` |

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
APP_CURRENCY=XOF
APP_CURRENCY_SYMBOL=FCFA
APP_CURRENCY_DECIMALS=0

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

- 2 utilisateurs (admin fournisseur + client démo),
- 5 catégories,
- 12 produits avec historique de stock initial,
- 9 clients (dont la fiche du client de démonstration),
- 10 commandes couvrant tous les statuts,
- 9 paiements / remboursements,
- 33 mouvements de stock.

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
| **Fournisseur** | `admin@example.com` | `Admin@1234` | Catalogue, stock, validation et livraison des commandes, clients (lecture/suppression), remboursements |
| **Client** | `user@example.com` | `User@1234` | Catalogue, panier, commandes, paiements, profil |

Le compte client est relié à une fiche client créée automatiquement. Les nouveaux inscrits obtiennent le rôle `user` et peuvent commander immédiatement. Le fournisseur ne crée ni ne modifie les fiches clients : il consulte et supprime uniquement celles qui n'ont aucune commande.

### Réinitialisation du mot de passe

Le mailer est configuré sur `log` en local. Après une demande de réinitialisation :

1. ouvrir `storage/logs/laravel.log` ;
2. y copier le lien généré ;
3. définir un nouveau mot de passe.

---

## Scénario de démonstration

1. **Connexion client** avec `user@example.com` / `User@1234`.
2. **Mon espace** : observer les commandes, le total payé, le reste à payer et les derniers paiements.
3. **Catalogue** : filtrer par catégorie, ouvrir une fiche produit et vérifier le stock disponible.
4. **Panier** : ajouter deux produits, modifier une quantité, puis passer la commande. La commande est créée en `pending`, les prix sont figés, le panier est vidé et aucun stock n'est encore décrémenté.
5. **Connexion fournisseur** avec `admin@example.com` / `Admin@1234`, puis **Commandes** : ouvrir la commande et cliquer sur **Confirmer**. Le stock est réservé.
6. **Test de stock insuffisant** : confirmer une commande dont la quantité dépasse le stock ; l'opération est refusée et intégralement annulée.
7. **Retour client** : ouvrir la commande confirmée et régler un acompte. Le statut de paiement passe à `partial`.
8. **Paiement complémentaire** : solder la commande ; le statut passe à `paid`.
9. **Avancement fournisseur** : `preparing` → `shipped` → `delivered`.
10. **Facture** : ouvrir la facture imprimable depuis l'espace client ou fournisseur.
11. **Remboursement** : sur une commande livrée, le fournisseur émet un remboursement partiel ou total.
12. **Annulation** : le client annule une commande encore en attente ; le fournisseur annule une commande confirmée, avec remboursement de l'acompte si nécessaire et restitution du stock.
13. **Catalogue et stock** : créer une catégorie, y rattacher un produit, enregistrer un mouvement de stock et consulter l'historique filtré.
14. **Clients** : vérifier que le fournisseur consulte les fiches, ne peut pas les créer ni les modifier, et ne supprime que les clients sans commande.
15. **Sécurité** : avec le compte client, tenter d'ouvrir `/orders` ou `/products/create` : réponse **403**. Un visiteur non connecté est redirigé vers `/login`, puis renvoyé vers la page demandée.

---

## Règles métier

### Commandes

- Une commande est créée par le client depuis son panier ; le fournisseur ne peut ni la créer, ni la modifier, ni la supprimer.
- Les prix et désignations sont **copiés** dans `order_items` : une modification ultérieure du produit ne change pas l'historique.
- Une commande en `pending` peut être annulée par son client ; une commande validée ne peut être annulée que par le fournisseur.
- La **confirmation** réserve le stock. Si un seul produit est insuffisant, toute l'opération est annulée (transaction SQL).
- L'**annulation** restitue le stock déjà réservé et conserve les lignes, paiements et historiques.
- Une commande annulée n'est jamais supprimée.

### Stock

- Le stock ne peut jamais devenir négatif.
- Chaque mouvement enregistre `stock_before`, `stock_after`, le type, la quantité signée, le motif, l'auteur et éventuellement la commande liée.
- Types : `in` (entrée), `out` (sortie), `adjustment` (inventaire, quantité absolue) et `return` (restitution automatique lors d'une annulation).

### Paiements

- Un paiement est enregistré par le client propriétaire de la commande, uniquement sur une commande `confirmed`, `preparing`, `shipped` ou `delivered`.
- Le montant ne peut jamais dépasser le **restant dû**.
- Un remboursement ne peut jamais dépasser le **net encaissé** (paiements − remboursements) et est enregistré par le fournisseur.
- Un remboursement direct n'est autorisé que sur une commande `delivered` ou `cancelled`.
- L'annulation d'une commande déjà payée exige le remboursement du montant encaissé.

---

## Rôles et sécurité

- Deux espaces distincts : routes client (`/catalogue`, `/panier`, `/mes-commandes`, `/mes-paiements`) et routes fournisseur (`/orders`, `/products`, `/categories`, `/clients`, `/payments`, `/stock-movements`).
- Middleware `admin` (`EnsureUserIsAdmin`) sur toutes les routes d'administration et d'écriture fournisseur.
- Vérifications de propriété côté serveur : un client ne peut consulter, payer, annuler ou imprimer que ses propres commandes.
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
├── Services/              # Order, Payment, Stock, Cart, ClientDashboard, Dashboard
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
├── account/               # Commandes et paiements du client
├── catalogue/ cart/       # Catalogue public-client et panier
├── categories/ clients/ products/ orders/ payments/ stock/
├── dashboard.blade.php    # Tableau de bord fournisseur
├── dashboard-client.blade.php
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
Tests:  57 passed (266 assertions)
```

Fichiers couverts :

| Fichier | Contenu |
|---|---|
| `AuthenticationTest` | Inscription, connexion, déconnexion, profil, réinitialisation |
| `AuthorizationTest` | Espaces client/fournisseur, écritures réservées aux admins (403) |
| `CatalogCrudTest` | CRUD catégories et produits, archivage, suppression client encadrée |
| `ClientJourneyTest` | Catalogue, panier, commandes personnelles, paiements, profil client |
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
| 4 | Application fonctionnelle : espace client (catalogue, panier, commandes, paiements) et espace fournisseur (produits, stock, validation) | `http://127.0.0.1:8000` après `php artisan migrate:fresh --seed` |
| 5 | Documentation : fonctionnement et principales règles métier | `docs/DOCUMENTATION.md` |
| 6 | Démonstration : scénario complet, du catalogue client à la livraison | `docs/DEMONSTRATION.md` |

Chaque document est disponible en Markdown (source), HTML (consultation) et PDF (impression) :

| Document | Markdown | HTML | PDF |
|---|---|---|---|
| 1. Document de conception | `docs/DOCUMENT_DE_CONCEPTION.md` | `docs/DOCUMENT_DE_CONCEPTION.html` | `docs/DOCUMENT_DE_CONCEPTION.pdf` |
| 5. Documentation | `docs/DOCUMENTATION.md` | `docs/DOCUMENTATION.html` | `docs/DOCUMENTATION.pdf` |
| 6. Démonstration | `docs/DEMONSTRATION.md` | `docs/DEMONSTRATION.html` | `docs/DEMONSTRATION.pdf` |

La page **`docs/index.html`** centralise les liens, un MCD statique est fourni dans `docs/assets/mcd.svg` et la galerie **`docs/captures/index.html`** présente les captures des deux espaces.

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
