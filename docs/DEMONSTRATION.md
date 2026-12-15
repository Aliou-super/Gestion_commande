# Scénario de démonstration

Ce guide accompagne la présentation de l'application. Il suppose que la base a été initialisée avec :

```bash
php artisan migrate:fresh --seed
php artisan serve
```

puis que l'application est ouverte sur **http://127.0.0.1:8000**.

## Comptes utilisés

| Rôle | E-mail | Mot de passe | Espace |
|---|---|---|---|
| Fournisseur (administrateur) | `admin@example.com` | `Admin@1234` | Catalogue, stock, validation et livraison des commandes, remboursements |
| Client | `user@example.com` | `User@1234` | Catalogue, panier, commandes, paiements et profil |

---

## Étape 1 — Connexion client et espace personnel

1. Ouvrir `/login` et saisir les identifiants du client (`user@example.com` / `User@1234`).
2. Observer le tableau de bord **Mon espace** : nombre de commandes, total payé, reste à payer, commandes livrées et derniers paiements.
3. Repérer les raccourcis **Parcourir le catalogue** et **Mon panier** dans la bannière.

**À montrer** : le menu client est limité à son espace (tableau de bord, catalogue, panier, mes commandes, mes paiements, profil). Les écrans d'administration ne sont pas exposés.

---

## Étape 2 — Catalogue par catégorie

1. Ouvrir **Catalogue** : les produits actifs sont présentés en cartes avec image, prix, catégorie et état du stock.
2. Filtrer par catégorie et effectuer une recherche par nom ou référence.
3. Ouvrir la fiche d'un produit : description, catégories, prix, stock disponible et sélecteur de quantité.
4. Tenter d'ouvrir un produit archivé (`is_active = false`) : il n'apparaît pas dans le catalogue.

**Résultat attendu** : seuls les produits actifs sont visibles ; la fiche produit propose le formulaire **Ajouter à ma commande**.

---

## Étape 3 — Panier et création de la commande

1. Depuis la fiche produit, ajouter une quantité au panier.
2. Ouvrir **Mon panier** : vérifier les lignes, les quantités, le sous-total et le total.
3. Modifier une quantité puis retirer une ligne pour montrer le recalcul immédiat.
4. Ajouter au moins deux produits différents, puis cliquer sur **Passer la commande**.
5. Renseigner éventuellement une note, puis valider.

**Résultat attendu** :

- la commande est créée au statut **En attente** (`pending`) avec une référence `CMD-…` ;
- les prix et libellés sont **figés** dans les lignes de commande ;
- le panier est vidé ;
- **aucun stock n'a encore été décrémenté**.

---

## Étape 4 — Validation par le fournisseur et réservation du stock

1. Se déconnecter, puis se connecter avec `admin@example.com` / `Admin@1234`.
2. Ouvrir **Commandes** : la nouvelle commande apparaît en attente, avec son client et son total.
3. Ouvrir la commande, puis cliquer sur **Confirmer**.
4. Ouvrir la fiche du produit concerné : le stock a baissé et un mouvement de type **Sortie** lié à la commande est enregistré.
5. Créer un scénario d'échec en confirmant une commande dont la quantité dépasse le stock disponible.

**Résultat attendu** : la confirmation réserve le stock de toutes les lignes ; si une seule ligne est insuffisante, la transaction est intégralement annulée (aucun mouvement partiel).

---

## Étape 5 — Paiement par le client

1. Se reconnecter avec le compte client, puis ouvrir **Mes commandes**.
2. Ouvrir la commande confirmée et constater que le formulaire de paiement est désormais disponible.
3. Régler un acompte (par exemple la moitié du total) par carte bancaire.
4. Vérifier que le statut de paiement passe à **Partiel** et que le solde restant est affiché.
5. Tenter un montant supérieur au reste dû : le serveur refuse.
6. Régler le solde restant : le statut passe à **Payé**.

**Résultat attendu** : les paiements sont enregistrés par le client propriétaire de la commande ; un autre client ne peut ni consulter ni payer cette commande (réponse **403**). Le paiement est simulé, sans transaction bancaire réelle.

---

## Étape 6 — Préparation, expédition et livraison

1. Revenir sur le compte fournisseur et ouvrir la commande.
2. Faire avancer la commande : **Préparer**, puis **Expédier**, puis **Livrer**.
3. Vérifier que chaque changement apparaît dans l'historique des statuts et que la date de livraison est renseignée.
4. Ouvrir la **facture** : elle reprend les lignes figées, la remise, la taxe, le total et les paiements.

**Résultat attendu** : le cycle `pending → confirmed → preparing → shipped → delivered` est tracé ; la facture est accessible au client propriétaire et au fournisseur.

---

## Étape 7 — Catalogue, catégories et stock (fournisseur)

1. Ouvrir **Produits** : 12 produits, références `PRD-…`, prix, stocks et badges d'alerte.
2. Créer une catégorie « Démonstration » avec une couleur, puis modifier un produit pour l'y rattacher.
3. Ouvrir **Mouvements de stock** : filtrer par produit et par type, puis créer une entrée « Réception fournisseur ».
4. Tenter une sortie supérieure au stock : refus, aucun mouvement créé.

**Résultat attendu** : seules les actions du fournisseur modifient le catalogue. Le stock suit exactement `stock_before + quantité = stock_after`.

---

## Étape 8 — Fichier clients (lecture et suppression)

1. Ouvrir **Clients** : 9 fiches, dont le client de démonstration relié au compte `user@example.com`.
2. Ouvrir une fiche : coordonnées, compte associé et historique des commandes.
3. Tenter de modifier une fiche : aucune route de création ou de modification n'est exposée (le fournisseur ne saisit pas les informations client).
4. Supprimer un client **sans commande** : la fiche est archivée.
5. Tenter de supprimer un client **avec commandes** : la suppression est refusée et l'historique est conservé.

**Résultat attendu** : le fournisseur consulte et supprime uniquement les fiches sans commande ; les coordonnées sont renseignées par le client depuis son profil.

---

## Étape 9 — Remboursement

1. Sur une commande livrée déjà payée, enregistrer un remboursement partiel.
2. Vérifier le nouveau solde net encaissé et le statut **Remboursé** si le montant couvre tout le dû.
3. Tenter un remboursement supérieur au net encaissé : refus.

**Résultat attendu** : seuls les remboursements sont enregistrés côté fournisseur ; le client voit l'opération dans **Mes paiements**.

---

## Étape 10 — Annulation

1. Avec le compte client, ouvrir une commande encore **En attente** et cliquer sur **Annuler la commande** : saisir un motif, confirmer.
2. Vérifier que la commande reste consultable au statut **Annulée** avec son motif et son historique.
3. Tenter d'annuler une commande déjà confirmée depuis l'espace client : le serveur refuse et invite à contacter le fournisseur.
4. Avec le compte fournisseur, annuler une commande confirmée ayant reçu un acompte : cocher **Rembourser l'acompte**, indiquer le motif, puis valider.

**Résultat attendu** : le stock réservé est restitué (mouvement `return`), un remboursement est créé le cas échéant, et l'historique est conservé.

---

## Étape 11 — Profil, coordonnées et mot de passe

1. Avec le compte client, ouvrir **Mon profil**.
2. Modifier le nom, l'avatar et les **coordonnées de livraison** (téléphone, adresse, ville), puis enregistrer.
3. Vérifier que les nouvelles coordonnées apparaissent sur les commandes.
4. Changer le mot de passe, se déconnecter, puis se reconnecter avec le nouveau mot de passe.

**Résultat attendu** : le client met à jour lui-même sa fiche ; le code client et le lien avec le compte restent gérés par l'application.

---

## Jeu de données seedé (repères)

- 5 catégories, 12 produits, 9 clients.
- 10 commandes couvrant : `pending`, `confirmed` (payée / non payée / partielle), `preparing`, `shipped`, `delivered`, `cancelled`, `refunded`.
- 9 paiements ou remboursements et 33 mouvements de stock.
- Client de démonstration : `user@example.com` (fiche `Utilisateur Démo`, deux commandes, dont une livrée et une partiellement payée).
- Produit en alerte : `Webcam Full HD` (`PRD-INFO-003`, stock 5 pour un seuil de 6).

---

## Nettoyage

Pour rejouer la démonstration depuis un état propre :

```bash
php artisan migrate:fresh --seed
```
