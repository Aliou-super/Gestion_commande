# Scénario de démonstration

Ce guide accompagne la présentation de l'application. Il suppose que la base a été initialisée avec :

```bash
php artisan migrate:fresh --seed
php artisan serve
```

puis que l'application est ouverte sur **http://127.0.0.1:8000**.

## Comptes utilisés

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Administrateur | `admin@example.com` | `Admin@1234` |
| Utilisateur (lecture seule) | `user@example.com` | `User@1234` |

---

## Étape 1 — Connexion et tableau de bord

1. Ouvrir `/login`, saisir les identifiants administrateur.
2. Observer le tableau de bord : chiffre d'affaires, encaissements, restant dû, répartition des commandes, alertes de stock et dernières commandes.

**À montrer** : les indicateurs sont calculés à partir des commandes non annulées et des paiements complétés.

---

## Étape 2 — Catalogue et clients

1. Ouvrir **Produits** : 12 produits, références `PRD-…`, prix, stocks et badges d'alerte.
2. Ouvrir la fiche d'un produit : ses catégories et son historique de mouvements de stock.
3. Créer une catégorie « Démonstration » avec une couleur, puis modifier un produit pour l'y rattacher.
4. Ouvrir **Clients** : 8 fiches. Créer un nouveau client et vérifier son code généré automatiquement (`CLT-……`).

---

## Étape 3 — Créer une commande multi-produits

1. Cliquer sur **Nouvelle commande**.
2. Choisir le client « Camille Martin ».
3. Ajouter deux lignes :
   - `Ordinateur portable Pro 14` (`PRD-INFO-001`), quantité 1 ;
   - `Clavier mécanique compact` (`PRD-ACC-001`), quantité 2.
4. Saisir une remise de `20,00 €` et une taxe de `5,00 €`.
5. Vérifier le recalcul automatique du sous-total et du total.
6. Enregistrer.

**Résultat attendu** : la commande porte une référence `CMD-…`, est au statut **En attente**, et **aucun stock n'a encore été décrémenté**.

---

## Étape 4 — Confirmation et stock

1. Ouvrir la commande créée, puis cliquer sur **Confirmer**.
2. Ouvrir le produit `PRD-INFO-001` : le stock a baissé de 1 et un mouvement de type **Sortie** lié à la commande apparaît.
3. Créer une seconde commande avec une quantité supérieure au stock disponible, puis tenter de la confirmer.

**Résultat attendu** : message d'erreur « Stock insuffisant… », aucune ligne de commande supplémentaire créée, aucun mouvement partiel : la transaction est intégralement annulée.

---

## Étape 5 — Paiement partiel puis complet

1. Sur la commande confirmée, enregistrer un paiement du **montant total ÷ 2** (espèces ou carte).
2. Vérifier que le statut de paiement passe à **Partiel** et que le solde restant est affiché.
3. Tenter un paiement supérieur au solde : le serveur le refuse.
4. Enregistrer le solde restant.

**Résultat attendu** : statut **Payé**, `paid_amount = total`.

---

## Étape 6 — Avancement et facture

1. Faire successivement **Préparer**, **Expédier**, **Livrer** depuis la fiche commande.
2. Vérifier que chaque changement apparaît dans l'historique des statuts.
3. Ouvrir la **facture** : elle reprend les lignes figées, la remise, la taxe, le total et les paiements.

---

## Étape 7 — Remboursement

1. Sur une commande livrée déjà payée, enregistrer un remboursement partiel.
2. Vérifier le nouveau solde net encaissé et le statut **Remboursé** si le montant couvre tout le dû.
3. Tenter un remboursement supérieur au net encaissé : refus.

---

## Étape 8 — Annulation avec remboursement

1. Ouvrir une commande confirmée ayant reçu un acompte.
2. Tenter l'annulation sans cocher le remboursement : le serveur refuse.
3. Cocher **Rembourser l'acompte**, indiquer le motif, puis annuler.

**Résultat attendu** : un remboursement est créé, le stock est restitué (mouvement `return`), la commande reste consultable au statut **Annulée** avec son motif et son historique intact.

---

## Étape 9 — Paiements, stocks et filtres

1. Ouvrir **Paiements** : la liste distingue encaissements et remboursements.
2. Ouvrir **Mouvements de stock** : filtrer par produit et par type, puis créer une entrée « Réception fournisseur ».
3. Vérifier que le stock du produit suit exactement `stock_before + quantité = stock_after`.
4. Tenter une sortie supérieure au stock : refus, aucun mouvement créé.

---

## Étape 10 — Droits d'accès

1. Se déconnecter, puis se connecter avec `user@example.com` / `User@1234`.
2. Consulter les pages Commandes, Produits, Clients, Paiements, Stocks : tout est lisible.
3. Tenter d'ouvrir `/products/create` ou `/orders/create` : réponse **403 — Accès refusé**.

**Résultat attendu** : le rôle `user` ne peut ni créer, ni modifier, ni valider, ni payer.

---

## Étape 11 — Profil et mot de passe

1. Ouvrir **Mon profil**, modifier le nom ou l'avatar, enregistrer.
2. Changer le mot de passe, se déconnecter, puis se reconnecter avec le nouveau mot de passe.

---

## Jeu de données seedé (repères)

- 5 catégories, 12 produits, 8 clients.
- 10 commandes couvrant : `pending`, `confirmed` (payée / non payée), `preparing`, `shipped`, `delivered`, `cancelled`, `refunded`.
- 8 paiements ou remboursements et 32 mouvements de stock.
- Produit en alerte : `Webcam Full HD` (`PRD-INFO-003`, stock 5 pour un seuil de 6).

---

## Nettoyage

Pour rejouer la démonstration depuis un état propre :

```bash
php artisan migrate:fresh --seed
```
