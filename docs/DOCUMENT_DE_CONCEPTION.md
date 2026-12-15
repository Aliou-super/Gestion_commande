# Document de conception — Plateforme de gestion de commandes

## 1. Analyse du problème

L'entreprise gère aujourd'hui ses commandes dans des cahiers et ses stocks dans des fichiers Excel.
Les principaux risques identifiés sont :

- la ressaisie et donc la duplication des informations (clients, produits, prix) ;
- la vente de produits indisponibles ;
- la perte de la valeur historique d'un prix lorsqu'il change ;
- l'impossibilité de savoir qui a payé quoi et quand ;
- l'absence de traçabilité des mouvements de stock ;
- la perte d'information lors d'une annulation ou d'un remboursement.

La base de données doit donc être **normalisée**, **transactionnelle** et **auditable**.

## 2. Entités et attributs

### 2.1 Utilisateurs (`users`)

| Attribut | Type | Rôle |
|---|---|---|
| id | BIGINT UNSIGNED PK | Identifiant |
| name | VARCHAR(255) | Nom complet |
| email | VARCHAR(255) UNIQUE | Identifiant de connexion |
| password | VARCHAR(255) | Mot de passe hashé (bcrypt) |
| role | ENUM(`admin`, `user`) | Droits d'accès |
| is_active | BOOLEAN | Compte actif ou suspendu |
| avatar | VARCHAR(255) NULL | Chemin de l'avatar |
| remember_token | VARCHAR(100) NULL | Session persistante |
| created_at / updated_at | TIMESTAMP | Audit |

Un utilisateur `user` possède au plus une fiche client (`users.id ← clients.user_id`). Un utilisateur `admin` n'a pas de fiche client.

### 2.2 Catégories (`categories`)

| Attribut | Type | Rôle |
|---|---|---|
| id | BIGINT UNSIGNED PK | Identifiant |
| name | VARCHAR(255) | Libellé |
| slug | VARCHAR(255) UNIQUE | URL lisible |
| description | TEXT NULL | Description |
| color | VARCHAR(20) NULL | Couleur d'affichage |
| is_active | BOOLEAN | Catégorie visible |
| created_at / updated_at | TIMESTAMP | Audit |

### 2.3 Produits (`products`)

| Attribut | Type | Rôle |
|---|---|---|
| id | BIGINT UNSIGNED PK | Identifiant |
| reference | VARCHAR(255) UNIQUE | Référence commerciale |
| name | VARCHAR(255) | Désignation |
| slug | VARCHAR(255) UNIQUE | URL lisible |
| description | TEXT NULL | Description |
| price | DECIMAL(12,2) | Prix de vente courant |
| cost_price | DECIMAL(12,2) NULL | Prix d'achat (marge) |
| stock | INTEGER UNSIGNED | Stock physique courant |
| stock_alert | INTEGER UNSIGNED | Seuil d'alerte |
| image | VARCHAR(255) NULL | Image locale |
| is_active | BOOLEAN | Produit vendable |
| deleted_at | TIMESTAMP NULL | Archivage logique |
| created_at / updated_at | TIMESTAMP | Audit |

> Le stock est une **donnée dérivée** de l'historique des mouvements. Il est conservé sur le produit
> pour des raisons de performance, mais il est toujours mis à jour dans la même transaction que le
> mouvement de stock correspondant.

### 2.4 Clients (`clients`)

| Attribut | Type | Rôle |
|---|---|---|
| id | BIGINT UNSIGNED PK | Identifiant |
| user_id | BIGINT UNSIGNED FK → users NULL | Compte client associé (unique) |
| code | VARCHAR(255) UNIQUE | Code client |
| first_name | VARCHAR(255) | Prénom |
| last_name | VARCHAR(255) | Nom |
| company | VARCHAR(255) NULL | Raison sociale |
| email | VARCHAR(255) NULL UNIQUE | E-mail |
| phone | VARCHAR(50) | Téléphone |
| address | TEXT NULL | Adresse |
| city | VARCHAR(255) NULL | Ville |
| notes | TEXT NULL | Commentaires |
| image | VARCHAR(255) NULL | Photo |
| is_active | BOOLEAN | Client actif |
| deleted_at | TIMESTAMP NULL | Archivage logique |
| created_at / updated_at | TIMESTAMP | Audit |

### 2.5 Commandes (`orders`)

| Attribut | Type | Rôle |
|---|---|---|
| id | BIGINT UNSIGNED PK | Identifiant |
| reference | VARCHAR(255) UNIQUE | Référence `CMD-...` |
| client_id | BIGINT UNSIGNED FK → clients | Client |
| user_id | BIGINT UNSIGNED FK → users NULL | Utilisateur créateur |
| status | ENUM(`pending`,`confirmed`,`preparing`,`shipped`,`delivered`,`cancelled`,`refunded`) | État |
| payment_status | ENUM(`unpaid`,`partial`,`paid`,`refunded`) | État du paiement (dérivé) |
| subtotal | DECIMAL(12,2) | Somme des lignes |
| discount | DECIMAL(12,2) | Remise globale |
| tax | DECIMAL(12,2) | Taxes |
| total | DECIMAL(12,2) | Net à payer |
| paid_amount | DECIMAL(12,2) | Net encaissé (paiements − remboursements) |
| order_date | DATE | Date de commande |
| expected_delivery_date | DATE NULL | Livraison prévue |
| stock_reserved_at | TIMESTAMP NULL | Date de réservation du stock |
| delivered_at | TIMESTAMP NULL | Date de livraison |
| cancelled_at | TIMESTAMP NULL | Date d'annulation |
| cancellation_reason | TEXT NULL | Motif d'annulation |
| notes | TEXT NULL | Notes internes |
| created_at / updated_at | TIMESTAMP | Audit |

### 2.6 Lignes de commande (`order_items`)

| Attribut | Type | Rôle |
|---|---|---|
| id | BIGINT UNSIGNED PK | Identifiant |
| order_id | BIGINT UNSIGNED FK → orders | Commande |
| product_id | BIGINT UNSIGNED FK → products | Produit |
| product_name | VARCHAR(255) | **Copie** du nom au moment de la commande |
| product_reference | VARCHAR(255) | **Copie** de la référence |
| unit_price | DECIMAL(12,2) | **Copie** du prix au moment de la commande |
| quantity | INTEGER UNSIGNED | Quantité |
| discount | DECIMAL(12,2) | Remise de ligne |
| line_total | DECIMAL(12,2) | Quantité × prix − remise |
| created_at / updated_at | TIMESTAMP | Audit |

> Contrainte d'unicité `(order_id, product_id)` : un produit n'apparaît qu'une seule fois par commande,
> les quantités sont cumulées. Les copies de nom, référence et prix garantissent l'historique même si
> le produit change ou est archivé.

### 2.7 Paiements (`payments`)

| Attribut | Type | Rôle |
|---|---|---|
| id | BIGINT UNSIGNED PK | Identifiant |
| reference | VARCHAR(255) UNIQUE | Référence `PAY-...` / `REF-...` |
| order_id | BIGINT UNSIGNED FK → orders | Commande |
| user_id | BIGINT UNSIGNED FK → users NULL | Caissier |
| type | ENUM(`payment`,`refund`) | Encaissement ou remboursement |
| method | ENUM(`cash`,`card`,`transfer`,`mobile_money`,`check`) | Moyen |
| amount | DECIMAL(12,2) | Montant positif |
| status | ENUM(`completed`,`cancelled`) | Statut |
| paid_at | DATETIME | Date de l'opération |
| notes | TEXT NULL | Commentaire |
| created_at / updated_at | TIMESTAMP | Audit |

> Un remboursement est un enregistrement de type `refund`. Le montant net encaissé vaut
> `Σ paiements complétés − Σ remboursements complétés`. Aucun enregistrement n'est supprimé.

### 2.8 Mouvements de stock (`stock_movements`)

| Attribut | Type | Rôle |
|---|---|---|
| id | BIGINT UNSIGNED PK | Identifiant |
| product_id | BIGINT UNSIGNED FK → products | Produit |
| user_id | BIGINT UNSIGNED FK → users NULL | Auteur |
| order_id | BIGINT UNSIGNED FK → orders NULL | Commande liée |
| type | ENUM(`in`,`out`,`adjustment`,`return`) | Nature |
| quantity | INTEGER (signé) | + entrée / − sortie |
| stock_before | INTEGER | Stock avant |
| stock_after | INTEGER | Stock après |
| reason | VARCHAR(255) | Motif |
| notes | TEXT NULL | Commentaire |
| created_at / updated_at | TIMESTAMP | Audit |

### 2.9 Historique des états (`order_status_histories`)

| Attribut | Type | Rôle |
|---|---|---|
| id | BIGINT UNSIGNED PK | Identifiant |
| order_id | BIGINT UNSIGNED FK → orders | Commande |
| user_id | BIGINT UNSIGNED FK → users NULL | Auteur du changement |
| from_status | VARCHAR(255) NULL | État précédent |
| to_status | VARCHAR(255) | Nouvel état |
| comment | TEXT NULL | Justification |
| created_at / updated_at | TIMESTAMP | Audit |

## 3. MCD (modèle conceptuel de données)

```mermaid
erDiagram
    USER ||--o{ ORDER : "crée"
    USER ||--o{ PAYMENT : "paie"
    USER ||--o{ STOCK_MOVEMENT : "effectue"
    USER ||--o{ ORDER_STATUS_HISTORY : "trace"
    USER ||--o| CLIENT : "possède un compte"

    CLIENT ||--o{ ORDER : "passe"
    ORDER ||--|{ ORDER_ITEM : "contient"
    PRODUCT ||--o{ ORDER_ITEM : "est commandé"
    ORDER ||--o{ PAYMENT : "reçoit"
    ORDER ||--o{ ORDER_STATUS_HISTORY : "a"
    ORDER ||--o{ STOCK_MOVEMENT : "génère"

    PRODUCT }o--o{ CATEGORY : "appartient"
    PRODUCT ||--o{ STOCK_MOVEMENT : "subit"

    USER {
        bigint id PK
        string name
        string email UK
        string password
        enum role
        boolean is_active
    }
    CLIENT {
        bigint id PK
        bigint user_id FK
        string code UK
        string first_name
        string last_name
        string email UK
        string phone
    }
    CATEGORY {
        bigint id PK
        string name
        string slug UK
    }
    PRODUCT {
        bigint id PK
        string reference UK
        string name
        decimal price
        int stock
        int stock_alert
        boolean is_active
    }
    ORDER {
        bigint id PK
        string reference UK
        bigint client_id FK
        bigint user_id FK
        enum status
        enum payment_status
        decimal subtotal
        decimal discount
        decimal tax
        decimal total
        decimal paid_amount
        date order_date
    }
    ORDER_ITEM {
        bigint id PK
        bigint order_id FK
        bigint product_id FK
        string product_name
        decimal unit_price
        int quantity
        decimal line_total
    }
    PAYMENT {
        bigint id PK
        string reference UK
        bigint order_id FK
        enum type
        enum method
        decimal amount
        enum status
        datetime paid_at
    }
    STOCK_MOVEMENT {
        bigint id PK
        bigint product_id FK
        bigint order_id FK
        enum type
        int quantity
        int stock_before
        int stock_after
    }
    ORDER_STATUS_HISTORY {
        bigint id PK
        bigint order_id FK
        string from_status
        string to_status
    }
```

### Cardinalités justifiées

| Relation | Cardinalité | Justification |
|---|---|---|
| Client → Commande | 1,N | Un client peut commander plusieurs fois ; une commande n'a qu'un client. |
| Utilisateur ↔ Client | 1,1 (côté client) | Un compte `user` possède au plus une fiche client ; une fiche peut exister sans compte (données historiques). |
| Commande → Ligne | 1,N (au moins 1) | Une commande sans ligne n'a aucun sens commercial. |
| Produit → Ligne | 1,N | Un produit peut être vendu dans plusieurs commandes ; une ligne désigne un seul produit. |
| Produit ↔ Catégorie | N,N | Un produit peut appartenir à plusieurs catégories et une catégorie regroupe plusieurs produits (table pivot). |
| Commande → Paiement | 1,N | Paiements partiels, compléments et remboursements. |
| Produit → Mouvement de stock | 1,N | Chaque entrée/sortie est historisée. |
| Commande → Historique d'état | 1,N | Traçabilité des changements de statut. |
| Utilisateur → Commande / Paiement / Mouvement | 1,N | Traçabilité de l'auteur des opérations. |

## 4. MLD (modèle logique de données)

```sql
users (id PK, name, email UNIQUE, password, role, is_active, avatar, remember_token,
       created_at, updated_at)

password_reset_tokens (email PK, token, created_at)
sessions (id PK, user_id, ip_address, user_agent, payload, last_activity)

categories (id PK, name, slug UNIQUE, description, color, is_active,
            created_at, updated_at)

clients (id PK, user_id FK NULL, code UNIQUE, first_name, last_name, company,
         email UNIQUE, phone, address, city, notes, image, is_active, deleted_at,
         created_at, updated_at)

products (id PK, reference UNIQUE, name, slug UNIQUE, description, price,
          cost_price, stock, stock_alert, image, is_active, deleted_at,
          created_at, updated_at)

category_product (category_id FK, product_id FK, created_at, updated_at,
                  PRIMARY KEY(category_id, product_id))

orders (id PK, reference UNIQUE, client_id FK, user_id FK, status, payment_status,
        subtotal, discount, tax, total, paid_amount, order_date,
        expected_delivery_date, stock_reserved_at, delivered_at, cancelled_at,
        cancellation_reason, notes, created_at, updated_at)

order_items (id PK, order_id FK, product_id FK, product_name, product_reference,
             unit_price, quantity, discount, line_total, created_at, updated_at,
             UNIQUE(order_id, product_id))

payments (id PK, reference UNIQUE, order_id FK, user_id FK, type, method, amount,
          status, paid_at, notes, created_at, updated_at)

stock_movements (id PK, product_id FK, user_id FK, order_id FK, type, quantity,
                 stock_before, stock_after, reason, notes, created_at, updated_at)

order_status_histories (id PK, order_id FK, user_id FK, from_status, to_status,
                        comment, created_at, updated_at)
```

## 5. Schéma relationnel

```text
CLIENT (id, user_id, code, first_name, last_name, company, email, phone, address, city,
        notes, image, is_active, deleted_at, created_at, updated_at)
        PK = id ; UQ = code, email
        FK user_id → USER(id) ON DELETE SET NULL

CATEGORY (id, name, slug, description, color, is_active, created_at, updated_at)
        PK = id ; UQ = slug

PRODUCT (id, reference, name, slug, description, price, cost_price, stock,
         stock_alert, image, is_active, deleted_at, created_at, updated_at)
        PK = id ; UQ = reference, slug

CATEGORY_PRODUCT (category_id, product_id, created_at, updated_at)
        PK = (category_id, product_id)
        FK category_id → CATEGORY(id) ON DELETE CASCADE
        FK product_id  → PRODUCT(id)  ON DELETE CASCADE

USER (id, name, email, password, role, is_active, avatar, remember_token,
      created_at, updated_at)
        PK = id ; UQ = email

ORDERS (id, reference, client_id, user_id, status, payment_status, subtotal,
        discount, tax, total, paid_amount, order_date, expected_delivery_date,
        stock_reserved_at, delivered_at, cancelled_at, cancellation_reason,
        notes, created_at, updated_at)
        PK = id ; UQ = reference
        FK client_id → CLIENT(id) ON DELETE RESTRICT
        FK user_id   → USER(id)   ON DELETE SET NULL

ORDER_ITEMS (id, order_id, product_id, product_name, product_reference,
             unit_price, quantity, discount, line_total, created_at, updated_at)
        PK = id ; UQ = (order_id, product_id)
        FK order_id   → ORDERS(id)   ON DELETE CASCADE
        FK product_id → PRODUCT(id)  ON DELETE RESTRICT

PAYMENTS (id, reference, order_id, user_id, type, method, amount, status,
          paid_at, notes, created_at, updated_at)
        PK = id ; UQ = reference
        FK order_id → ORDERS(id) ON DELETE RESTRICT
        FK user_id  → USER(id)   ON DELETE SET NULL

STOCK_MOVEMENTS (id, product_id, user_id, order_id, type, quantity, stock_before,
                 stock_after, reason, notes, created_at, updated_at)
        PK = id
        FK product_id → PRODUCT(id) ON DELETE RESTRICT
        FK user_id    → USER(id)    ON DELETE SET NULL
        FK order_id   → ORDERS(id)  ON DELETE SET NULL

ORDER_STATUS_HISTORIES (id, order_id, user_id, from_status, to_status, comment,
                        created_at, updated_at)
        PK = id
        FK order_id → ORDERS(id) ON DELETE CASCADE
        FK user_id  → USER(id)   ON DELETE SET NULL
```

## 6. Règles métier et leur implémentation

| # | Règle | Implémentation technique |
|---|---|---|
| 1 | Un client ne peut pas avoir deux codes identiques. | Contrainte `UNIQUE` + validation `unique:clients,code`. |
| 2 | Une commande appartient à un seul client. | `orders.client_id` NOT NULL + FK RESTRICT. |
| 3 | Une commande contient au moins un produit. | Validation `items` obligatoire + service vérifiant `count > 0`. |
| 4 | Un produit peut être dans plusieurs catégories. | Table pivot `category_product` et `belongsToMany`. |
| 5 | Le prix est figé au moment de la commande. | Copies `unit_price`, `product_name`, `product_reference` dans `order_items`. |
| 6 | Une commande ne peut pas dépasser le stock. | `OrderService::confirm()` verrouille chaque produit (`lockForUpdate`) et vérifie `stock >= quantité` avant toute écriture. Toute insuffisance annule la transaction. |
| 7 | Les paiements partiels sont possibles mais le total payé ne dépasse pas le dû. | `PaymentService` calcule le solde restant et refuse un encaissement supérieur. |
| 8 | Un remboursement ne peut pas dépasser le net encaissé. | `PaymentService::refund()` vérifie `amount <= paid_amount`. |
| 9 | Chaque mouvement de stock est traçable. | `stock_movements` conserve type, quantité signée, stock avant/après, auteur et commande. |
| 10 | Une annulation conserve l'historique. | Aucune suppression : statut `cancelled`, motif, date, historique d'état et remboursements conservés. |
| 11 | Le stock est restitué à l'annulation d'une commande réservée. | `OrderService::cancel()` crée des mouvements `return`. |
| 12 | Les opérations multi-tables sont atomiques. | `DB::transaction` + `lockForUpdate` pour commandes, paiements et stock. |
| 13 | Seul l'administrateur gère le catalogue, le stock et la validation des commandes. | Middleware `admin` sur les routes d'administration ; le client ne dispose que de son catalogue, de son panier et de ses propres commandes. |
| 14 | Les données historiques ne sont jamais perdues. | `softDeletes` sur produits/clients, FK `RESTRICT`, pas de suppression des commandes. |
| 15 | Un client n'accède qu'à ses propres commandes, paiements et factures. | `Order::isOwnedBy()` et vérification de propriété dans `MyOrderController` et `PaymentController` ; `StorePaymentRequest` refuse un tiers. |
| 16 | Le fournisseur ne saisit pas les informations client. | Aucune route `clients.create/store/edit/update` ; seules `index`, `show` et `destroy` (sans commande) sont exposées. |

## 7. Cycle de vie d'une commande

```text
pending ──validation──> confirmed ──préparation──> preparing ──expédition──> shipped ──livraison──> delivered
   │                        │                          │                        │
   └──── annulation ────────┴──────── annulation ─────┴──── annulation ────────┘
                                   (restitution du stock)                      
```

- `pending` : commande créée par le client, **aucun impact sur le stock** ; le client peut encore l'annuler.
- `confirmed` : stock réservé (mouvements `out`), uniquement si le stock est suffisant.
- `preparing`, `shipped` : avancement logistique.
- `delivered` : livraison finale ; annulation impossible, seul un remboursement est possible.
- `cancelled` : annulation, historique conservé, stock restitué si déjà réservé.
- `refunded` : commande intégralement remboursée.

## 8. Choix de conception

1. **Prix historisé dans les lignes** : on ne dépend jamais du prix courant du produit pour recalculer une ancienne commande.
2. **Paiements en lignes immuables** : les remboursements sont des lignes de type `refund`, ce qui garantit une piste d'audit.
3. **Stock + mouvements** : le champ `products.stock` est un cache rapide, mais la vérité auditable se trouve dans `stock_movements`.
4. **Annulation plutôt que suppression** : la commande annulée reste consultable avec son motif et son historique.
5. **Transactions et verrous pessimistes** : deux commandes simultanées ne peuvent pas réserver le même stock.
6. **Pivot catégories** : réponse à la problématique « un produit appartient à plusieurs catégories » sans duplication.
7. **Séparation des responsabilités** : contrôleurs fins, règles métier dans `app/Services`, validation dans `FormRequest`.
