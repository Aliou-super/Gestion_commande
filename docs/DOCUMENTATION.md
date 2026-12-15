# Documentation — Fonctionnement et règles métier

**Plateforme de gestion de commandes** · Laravel 12 · MySQL/MariaDB · Blade · Bootstrap 5

Ce document explique **comment fonctionne l'application** et comment les **règles métier** de l'énoncé sont appliquées. Il complète le document de conception (MCD, MLD, schéma relationnel) et le scénario de démonstration.

---

## 1. Présentation

L'application centralise le processus commercial de l'entreprise : catalogue de produits, clients, commandes multi-produits, paiements partiels ou complets, remboursements, mouvements de stock et tableau de bord.

Elle remplace les cahiers et fichiers Excel par une base de données **normalisée**, des opérations **transactionnelles** et un **historique complet** des évènements.

### Ce que fait l'application

| Domaine | Fonctions |
|---|---|
| Authentification | Inscription, connexion, déconnexion, profil, avatar, changement et réinitialisation du mot de passe |
| Rôles | `admin` (fournisseur : catalogue, stock, validation/livraison, clients en lecture) et `user` (client : catalogue, panier, commandes, paiements) |
| Catalogue | Catégories (relation N,N avec les produits), produits, prix, stock, seuil d'alerte, images |
| Clients | Fiches clients, code automatique, coordonnées, historique des commandes |
| Commandes | Lignes multi-produits, prix figés, remise, taxe, cycle de vie, facture |
| Paiements | Encaissements partiels ou complets, plafond au montant dû, remboursements |
| Stocks | Entrées, sorties, ajustements, restitution à l'annulation, historique filtrable |
| Tableau de bord | Chiffre d'affaires, encaissements, restant dû, répartition des statuts, alertes de stock |

---

## 2. Installation et lancement

### Prérequis

- PHP 8.2 ou supérieur
- Composer 2
- MySQL 8 ou MariaDB 10.4 ou supérieur

### Mise en route

```bash
composer install
copy .env.example .env
php artisan key:generate

# Créer la base dans MySQL/MariaDB :
# CREATE DATABASE gestion_commandes CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

php artisan migrate:fresh --seed
php artisan serve
```

L'application est alors disponible sur **http://127.0.0.1:8000**.

### Comptes de démonstration

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Fournisseur (administrateur) | `admin@example.com` | `Admin@1234` |
| Client | `user@example.com` | `User@1234` |

Le compte client est automatiquement relié à une fiche client. L'inscription crée le compte et la fiche, puis le client peut commander immédiatement.

### Réinitialisation du mot de passe

Le mailer est configuré sur `log` en développement : le lien de réinitialisation est écrit dans `storage/logs/laravel.log`. Le professeur ou l'étudiant peut copier ce lien pour définir un nouveau mot de passe sans serveur SMTP.

---

## 3. Rôles et droits d'accès

| Action | Visiteur | `user` (client) | `admin` (fournisseur) |
|---|---|---|---|
| Consulter le catalogue et les fiches produit | Non (redirigé vers `/login`) | Oui | Oui |
| Gérer son panier et passer une commande | Non | Oui | Non |
| Consulter ses commandes, factures et paiements | Non | Oui (ses propres données) | Oui (toutes les commandes) |
| Payer une commande confirmée | Non | Oui (ses propres commandes) | Non |
| Annuler une commande en attente | Non | Oui (ses propres commandes) | Non |
| Valider, préparer, expédier, livrer, annuler une commande | Non | Non (403) | Oui |
| Créer / modifier / supprimer un produit ou une catégorie | Non | Non (403) | Oui |
| Consulter les fiches clients | Non | Non (403) | Oui |
| Créer / modifier une fiche client | Non | Non (403) | Non (aucune route) |
| Supprimer un client sans commande | Non | Non (403) | Oui |
| Enregistrer un remboursement | Non | Non (403) | Oui |
| Ajuster le stock | Non | Non (403) | Oui |
| Modifier son propre profil, ses coordonnées et son mot de passe | Non | Oui | Oui |

La protection est appliquée **côté serveur** par le middleware `EnsureUserIsAdmin` sur les routes d'administration. Les contrôleurs client vérifient en plus la **propriété** de la commande avant toute consultation, paiement, annulation ou facture. Le masquage des boutons dans les vues n'est qu'un confort visuel.

Après une tentative d'accès à une page protégée, un visiteur non connecté est redirigé vers la page de connexion, puis renvoyé vers la page demandée grâce à la redirection `intended`.

---

## 4. Organisation de l'application

### Navigation

Le menu s'adapte au rôle :

**Espace client**

1. **Tableau de bord** — commandes, paiements, reste à payer et suggestions ;
2. **Catalogue** — produits actifs, filtres par catégorie et fiches produit ;
3. **Panier** — lignes, quantités et passage de commande ;
4. **Mes commandes** — suivi, facture, paiement et annulation d'une commande en attente ;
5. **Mes paiements** — encaissements et remboursements personnels ;
6. **Profil** — informations personnelles, coordonnées de livraison et mot de passe.

**Espace fournisseur**

1. **Tableau de bord** — chiffre d'affaires, encaissements, restant dû, statuts et alertes ;
2. **Commandes** — liste, filtres, validation, préparation, expédition, livraison, annulation et facture ;
3. **Produits** — catalogue et fiches ;
4. **Catégories** — classement des produits ;
5. **Clients** — consultation et suppression encadrée ;
6. **Paiements** — encaissements et remboursements ;
7. **Stocks** — mouvements et ajustements ;
8. **Profil** — informations personnelles et mot de passe.

### Architecture MVC

| Couche | Rôle | Emplacement |
|---|---|---|
| Modèles | Relations, casts, accesseurs Eloquent | `app/Models` |
| Vues | Présentation Blade, mise en forme Bootstrap | `resources/views` |
| Contrôleurs | Orchestration des requêtes | `app/Http/Controllers` |
| Validation | Form Requests et messages en français | `app/Http/Requests` |
| Règles métier | Services transactionnels | `app/Services` |
| Accès | Routes et middleware | `routes/web.php`, `app/Http/Middleware` |
| Enums | Statuts, types et libellés typés | `app/Enums` |
| Schéma | Migrations et export SQL | `database/migrations`, `database/schema.sql` |

Les contrôleurs restent fins : les calculs, les contrôles de stock et les changements de statut sont délégués aux services `OrderService`, `PaymentService`, `StockService`, `CartService`, `ClientDashboardService` et `DashboardService`.

---

## 5. Fonctionnement des modules

### 5.1 Authentification et profil

- **Inscription** : nom, e-mail unique, mot de passe confirmé. Le compte créé a le rôle `user`, est actif et reçoit automatiquement une fiche client (`clients.user_id`).
- **Connexion** : e-mail + mot de passe, avec limitation à 5 tentatives (blocage temporaire). Un compte désactivé (`is_active = false`) est refusé.
- **Déconnexion** : invalidation de la session et régénération du jeton CSRF.
- **Profil** : modification du nom, de l'e-mail, de l'avatar, des coordonnées de livraison et du mot de passe. Le nom et l'e-mail sont synchronisés avec la fiche client.
- **Mot de passe oublié** : jeton signé envoyé par e-mail (journalisé en local).

### 5.2 Tableaux de bord

**Fournisseur** — les indicateurs sont calculés à partir des commandes **non annulées** et des paiements **complétés** :

- chiffre d'affaires (somme des totaux),
- montant encaissé (paiements − remboursements),
- restant dû,
- nombre de commandes par statut,
- produits sous le seuil d'alerte,
- dernières commandes.

**Client** — `ClientDashboardService` limite les calculs aux commandes du client connecté : nombre de commandes, commandes en cours et en attente, total payé, reste à payer, commandes livrées, derniers paiements et derniers produits du catalogue.

### 5.3 Catégories et produits

- Une catégorie possède un nom, un slug unique, une couleur et un état actif.
- Un produit peut appartenir à **plusieurs catégories** (table pivot `category_product`).
- Un produit possède une référence unique, un prix de vente, un coût d'achat, un stock, un seuil d'alerte et une image.
- Les produits utilisés dans une commande ne sont pas supprimés : ils sont **archivés** (`deleted_at`) pour conserver l'historique.

### 5.4 Clients

- Le code client (`CLT-…`) est généré automatiquement.
- Une fiche client est créée à l'inscription et reliée au compte (`clients.user_id`).
- Le client met à jour ses coordonnées (téléphone, adresse, ville) depuis son profil ; son nom et son e-mail sont synchronisés.
- Le fournisseur consulte les fiches mais ne peut ni les créer ni les modifier.
- Un client sans commande peut être supprimé (archivage logique) ; la suppression est refusée s'il possède des commandes.
- La fiche client donne accès à son historique de commandes.

### 5.5 Panier et passage de commande

- Le panier est stocké en **session** (`CartService`) : produit, quantité, prix unitaire et total.
- L'ajout est refusé pour un produit inactif ou si la quantité demandée dépasse le stock disponible.
- Les quantités peuvent être modifiées ou les lignes supprimées ; les totaux sont recalculés.
- Le passage de commande crée une commande `pending` pour la fiche client du compte connecté, fige les prix dans `order_items`, vide le panier et ne touche pas encore au stock.

### 5.6 Commandes

Une commande se compose :

- d'un **client** unique ;
- d'une ou plusieurs **lignes** (produit, quantité, prix) ;
- d'une remise globale et d'une taxe ;
- d'un statut et d'un statut de paiement.

À l'enregistrement, le nom, la référence et le prix du produit sont **copiés** dans la ligne de commande. Une modification ultérieure du produit ne change donc jamais une commande passée.

La commande est créée par le client depuis son panier. Le fournisseur ne dispose d'aucune route de création, de modification ou de suppression : il valide, prépare, expédie, livre ou annule. Le client ne voit que ses propres commandes et peut annuler une commande encore `pending`.

### 5.7 Paiements

- Un paiement est un enregistrement **immuable** de type `payment` ou `refund`.
- Le **net encaissé** vaut : somme des paiements complétés − somme des remboursements complétés.
- Le client enregistre un paiement sur ses propres commandes confirmées ; l'admin ne saisit pas d'encaissement.
- Un paiement ne peut pas dépasser le **restant dû**.
- Un remboursement ne peut pas dépasser le **net encaissé** et est réservé au fournisseur.
- Aucun paiement n'est supprimé : une erreur se corrige par une opération inverse.

### 5.8 Stocks

Chaque entrée, sortie, ajustement ou restitution crée un mouvement dans `stock_movements` avec :

- le type (`in`, `out`, `adjustment`, `return`) ;
- la quantité signée ;
- le stock **avant** et **après** ;
- l'auteur et, si applicable, la commande liée.

Le champ `products.stock` est un cache rapide, mais la vérité auditable reste l'historique des mouvements. Une sortie supérieure au stock est refusée.

---

## 6. Cycle de vie d'une commande

```text
pending ──validation──> confirmed ──préparation──> preparing ──expédition──> shipped ──livraison──> delivered
   │                        │                          │                        │
   └──── annulation ────────┴──────── annulation ─────┴──── annulation ────────┘
                                   (restitution du stock)
```

| Statut | Signification | Stock |
|---|---|---|
| `pending` | Commande saisie | Non réservé |
| `confirmed` | Commande validée | Réservé (sorties) |
| `preparing` | En préparation | Réservé |
| `shipped` | Expédiée | Réservé |
| `delivered` | Livrée | Réservé (consommé) |
| `cancelled` | Annulée | Restitué si réservé |
| `refunded` | Intégralement remboursée | Selon statut précédent |

Règles de transition :

- une commande est créée par le client depuis son panier ; le fournisseur ne la modifie ni ne la supprime ;
- le client peut annuler une commande encore `pending` ;
- le fournisseur peut annuler une commande `confirmed`, `preparing` ou `shipped` (avec remboursement si un encaissement existe) ;
- une commande validée ne peut plus être modifiée ;
- une commande livrée peut faire l'objet d'un remboursement ;
- chaque changement de statut est tracé dans `order_status_histories`.

---

## 7. Règles métier appliquées

| # | Règle de l'énoncé | Application dans le code |
|---|---|---|
| 1 | Un client peut effectuer plusieurs commandes, une commande a un seul client | `orders.client_id` NOT NULL, FK `RESTRICT` |
| 2 | Une commande contient plusieurs produits | Table `order_items`, validation d'au moins une ligne |
| 3 | Un produit peut apparaître dans plusieurs commandes | FK `order_items.product_id` |
| 4 | Un produit appartient à une ou plusieurs catégories | Table pivot `category_product` + `belongsToMany` |
| 5 | Une commande peut recevoir plusieurs paiements | Table `payments` liée à `orders` |
| 6 | Le montant payé ne dépasse pas le montant dû | `PaymentService::record()` compare au solde restant |
| 7 | La commande ne peut pas être validée si le stock est insuffisant | `OrderService::confirm()` + `lockForUpdate`, rollback complet |
| 8 | Chaque mouvement de stock est traçable | `stock_movements` : type, quantité signée, avant/après, auteur |
| 9 | Une commande annulée conserve son historique | Statut `cancelled`, motif, date, historique et paiements conservés |
| 10 | Le prix est conservé même si le produit change | Copie de `unit_price`, `product_name`, `product_reference` |
| 11 | Les paiements partiels et complets sont gérés | Montant libre ≤ restant dû, statut `partial` puis `paid` |
| 12 | Les annulations et remboursements ne perdent aucune information | Remboursements en lignes `refund`, stock restitué, aucune suppression |

### Détail des contrôles sensibles

- **Stock insuffisant** : la confirmation verrouille les produits un par un, vérifie chaque quantité, puis écrit les mouvements. Si une seule ligne manque, toute la transaction est annulée : aucune commande partiellement validée.
- **Paiement trop élevé** : le service calcule `total − paid_amount` et refuse tout montant supérieur.
- **Remboursement trop élevé** : le service calcule le net encaissé et refuse tout montant supérieur.
- **Annulation d'une commande payée** : elle exige le remboursement explicite de l'acompte, puis restitue le stock réservé.
- **Annulation côté client** : le contrôleur vérifie la propriété de la commande et refuse toute commande qui n'est plus `pending`.
- **Suppression** : une commande n'est jamais supprimée ; les produits et clients référencés sont archivés.

---

## 8. Cohérence des données et transactions

Les opérations qui touchent plusieurs tables sont exécutées dans une transaction SQL (`DB::transaction`) :

| Opération | Tables modifiées |
|---|---|
| Création / modification d'une commande | `orders`, `order_items` |
| Confirmation | `orders`, `products`, `stock_movements`, `order_status_histories` |
| Avancement | `orders`, `order_status_histories` |
| Annulation | `orders`, `products`, `stock_movements`, `payments`, `order_status_histories` |
| Paiement / remboursement | `payments`, `orders` |
| Ajustement de stock | `products`, `stock_movements` |

En cas d'erreur (stock insuffisant, montant invalide, exception), le rollback remet la base dans son état initial. Les verrous pessimistes (`lockForUpdate`) empêchent deux confirmations simultanées de réserver le même stock.

---

## 9. Sécurité

- Mots de passe hachés avec **bcrypt**.
- Protection **CSRF** sur tous les formulaires.
- Échappement automatique des sorties par **Blade**.
- Validation stricte des entrées via les **Form Requests**.
- Contrôle d'accès serveur par **middleware**.
- Limitation des tentatives de connexion.
- Images et fichiers contrôlés (type, taille), stockés localement.
- Aucune donnée sensible versionnée : `.env.example` fourni à la place de `.env`.

---

## 10. Tests automatisés

La suite couvre l'authentification, les autorisations, le CRUD et les règles métier.

```bash
php artisan test
```

| Fichier | Contenu |
|---|---|
| `AuthenticationTest` | Inscription, connexion, déconnexion, profil, mot de passe |
| `AuthorizationTest` | Espaces client/fournisseur, écritures refusées aux clients (403) |
| `CatalogCrudTest` | Catégories, produits, archivage, suppression client encadrée |
| `ClientJourneyTest` | Catalogue, panier, commandes personnelles, paiements, profil client |
| `OrderWorkflowTest` | Commande multi-produits, stock, annulation, cycle complet |
| `PaymentTest` | Paiements partiels/complets, plafonds, remboursements |
| `StockMovementTest` | Entrées, sorties, ajustements, filtres |
| `ExampleTest` | Redirection des invités |

Résultat de référence : **57 tests, 266 assertions, 100 % de réussite**.

Scénarios sensibles vérifiés :

- stock insuffisant → rollback complet ;
- paiement supérieur au dû → refus ;
- remboursement supérieur au net encaissé → refus ;
- annulation d'une commande payée sans remboursement → refus ;
- annulation avec remboursement → stock restitué et historique conservé ;
- annulation d'une commande confirmée par le client → refus ;
- commande, facture ou paiement d'un autre client → `403` ;
- produit ou client utilisé → archivage au lieu de suppression ;
- client non admin → `403` sur les pages et formulaires d'administration.

---

## 11. Structure du projet

```text
app/
├── Enums/                  Statuts, rôles, types de paiement et de mouvement
├── Http/
│   ├── Controllers/        Auth, Dashboard, CRUD
│   ├── Middleware/         EnsureUserIsAdmin
│   └── Requests/           Validation des formulaires
├── Models/                 Modèles Eloquent
├── Providers/              Directives Blade
├── Services/               Order, Payment, Stock, Cart, ClientDashboard, Dashboard
└── Support/                Money, ReferenceGenerator, ImageUploader

database/
├── factories/              Données de test
├── migrations/             Structure de la base
├── seeders/                Jeu de démonstration
└── schema.sql              Export SQL complet

docs/
├── DOCUMENT_DE_CONCEPTION.md   MCD, MLD, schéma relationnel
├── DOCUMENTATION.md            Ce document
└── DEMONSTRATION.md            Scénario pas-à-pas

public/
├── css/ js/                Styles et scripts
├── images/defaults/        Images locales + CREDITS.md
└── vendor/                 Bootstrap, icônes, Chart.js

resources/views/
├── account/                Commandes et paiements du client
├── catalogue/ cart/        Catalogue et panier
├── categories/ clients/ products/ orders/ payments/ stock/
├── dashboard.blade.php     Tableau de bord fournisseur
└── dashboard-client.blade.php

tests/Feature/              Auth, autorisations, parcours client, métier
```

---

## 12. Limites et perspectives

### Limites actuelles

- Paiement simulé, sans passerelle bancaire réelle : le client saisit lui-même le moyen de paiement dans l'application.
- E-mails journalisés en local, pas d'envoi SMTP de production.
- Facture imprimable via le navigateur, sans export PDF serveur.
- Gestion d'un seul entrepôt.
- Pas d'API REST publique.

### Perspectives

- Intégration Stripe ou PayPal.
- Envoi d'e-mails transactionnels (SMTP, files d'attente).
- Export PDF natif des factures.
- Gestion multi-entrepôts et transferts de stock.
- Journal d'audit global et notifications.
- API REST et application mobile.
- Rôles supplémentaires (gestionnaire de stock, comptable).

---

*Documentation — plateforme de gestion de commandes, exercice pratique n°04.*
