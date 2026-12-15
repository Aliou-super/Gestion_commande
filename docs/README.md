# Livrables du projet

Ce dossier contient les documents demandés dans l'énoncé **Exercice pratique n°04**. Chaque livrable est identifié ci-dessous avec son emplacement exact.

## Les 6 livrables attendus

| # | Livrable de l'énoncé | Emplacement | Format |
|---|---|---|---|
| 1 | **Document de conception** : MCD, MLD et schéma relationnel | [`DOCUMENT_DE_CONCEPTION.md`](DOCUMENT_DE_CONCEPTION.md) | Markdown, HTML, PDF |
| 2 | **Scripts SQL ou migrations** : structure complète de la base | [`../database/migrations/`](../database/migrations) et [`../database/schema.sql`](../database/schema.sql) | PHP / SQL |
| 3 | **Code source** : projet Laravel organisé selon l'architecture MVC | [`../app/`](../app), [`../resources/views/`](../resources/views), [`../routes/web.php`](../routes/web.php) | PHP / Blade |
| 4 | **Application fonctionnelle** : espace client (catalogue, panier, commandes, paiements) et espace fournisseur (produits, stock, validation) | `http://127.0.0.1:8000` après `php artisan migrate:fresh --seed` | Application web |
| 5 | **Documentation** : fonctionnement et principales règles métier | [`DOCUMENTATION.md`](DOCUMENTATION.md) | Markdown, HTML, PDF |
| 6 | **Démonstration** : scénario complet, du catalogue client à la livraison | [`DEMONSTRATION.md`](DEMONSTRATION.md) | Markdown, HTML, PDF |

## Documents disponibles

| Document | Markdown | HTML | PDF |
|---|---|---|---|
| 1. Document de conception | [`DOCUMENT_DE_CONCEPTION.md`](DOCUMENT_DE_CONCEPTION.md) | `DOCUMENT_DE_CONCEPTION.html` | `DOCUMENT_DE_CONCEPTION.pdf` |
| 5. Documentation | [`DOCUMENTATION.md`](DOCUMENTATION.md) | `DOCUMENTATION.html` | `DOCUMENTATION.pdf` |
| 6. Démonstration | [`DEMONSTRATION.md`](DEMONSTRATION.md) | `DEMONSTRATION.html` | `DEMONSTRATION.pdf` |

La page [`index.html`](index.html) centralise les liens vers les versions HTML et PDF.

## Parcours de lecture conseillé

1. **`DOCUMENT_DE_CONCEPTION.pdf`** — analyse, entités, MCD, MLD, schéma relationnel et cardinalités justifiées.
2. **`DOCUMENTATION.pdf`** — installation, rôles, fonctionnement des modules et règles métier.
3. **`DEMONSTRATION.pdf`** — script de présentation : catalogue client, panier, confirmation, paiements, livraison.
4. **`../database/schema.sql`** — structure SQL complète de la base.
5. **`captures/index.html`** — aperçu visuel des espaces client et fournisseur.

## Rappels

- Application : `http://127.0.0.1:8000`
- Admin (fournisseur) : `admin@example.com` / `Admin@1234`
- Client : `user@example.com` / `User@1234`
- Tests : `php artisan test` → 57 tests, 266 assertions
