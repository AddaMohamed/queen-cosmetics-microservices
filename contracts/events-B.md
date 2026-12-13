# Événements côté B (à intégrer dans `contracts/events.md`, fichier commun)

Enveloppe : `{"id","type","version":1,"occurred_at","data"}`. Flux `queen.<émetteur>`, champ Redis `payload` (JSON).
Groupe = nom du service abonné. Acquitté après traitement.

| Type | Sens pour B | data |
|---|---|---|
| `commande.creee` / `acceptee` / `refusee` / `livree` | commandes émet | voir plan d'équipe |
| `produit.modifie` | catalogue émet à chaque modification | `produit_id, nom` |
| `produit.supprime` | catalogue émet à la suppression **définitive** seulement (la corbeille garde avis et favoris, comme aujourd'hui) | `produit_id` |
| `commande.refusee` | catalogue libère le stock de `reference` | |
| `avis.note_changee`, `favori.compte_change` | catalogue met à jour ses copies | |
| `produit.supprime` | packs retire le produit des packs | |
| `utilisateur.anonymise` | commandes remplace nom et e-mail | |

## Moment de la confirmation du stock

`reserve` à la commande (le stock baisse tout de suite, comme aujourd'hui), `confirm` juste après
l'enregistrement. Une réservation non confirmée expire après 10 minutes. Un refus passe par `commande.refusee`.

## Manques du plan, à décider par l'équipe (rien n'est inventé côté code)

1. **Promo des publicités** : aujourd'hui le prix = max(promo du produit, réduction d'une publicité liée).
   Les publicités sont chez contenu (C) et aucun contrat ne les transmet au catalogue.
   Proposition : événement `publicite.reduction_changee {produit_id, reduction}` émis par contenu.
   En attendant, seule la promo du produit est appliquée.
2. **« buyers » sur la fiche produit** : nombre de clients ayant commandé. Aucune route ni événement.
3. Champs ajoutés, marqués PROPOSITION dans les openapi (marque, categorie, sous_categorie, image du pack).
