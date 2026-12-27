# Front Office — Connexion et CRUD Centres / Adresses

## Compte de démonstration
- E-mail : `demo@bloodlink.tn`
- Mot de passe : `Bloodlink2026!`

Le mot de passe est enregistré dans `users.password` avec `password_hash()` (jamais en clair).
Ce compte est un compte de test. Changez/supprimez-le avant une mise en production.

## Installation / mise à jour de la base
Le projet utilise un seul schéma MySQL : `centre_et_adrese11`. Tous les éléments nécessaires au CRUD personnel (table `users`, colonne `centres.owner_user_id`, index et clé étrangère) sont déjà intégrés dans le fichier unique `database/adresse et centre11.sql`. Il n’y a aucun deuxième schéma ni fichier de migration séparé. Avant de réimporter sur une base qui contient déjà des données, faites une sauvegarde complète et vérifiez que son nom est bien `centre_et_adrese11`.

## Tester
1. Démarrer Apache et MySQL dans XAMPP.
2. Ouvrir `http://localhost/bloodlink_809/frontoffice/connexion.php`.
3. Se connecter avec les identifiants ci-dessus.
4. Ouvrir `http://localhost/bloodlink_809/frontoffice/gestion_centres.php`.
5. Tester l'ajout d'un centre avec son adresse liée.
6. Modifier puis supprimer uniquement un centre créé avec ce compte.
7. Vérifier qu'un autre utilisateur ne peut ni afficher en édition, ni modifier, ni supprimer ce centre.
8. Vérifier dans phpMyAdmin les tables `centres`, `adresses` et `users` (colonne `centres.owner_user_id`).
9. Se déconnecter, puis vérifier que `gestion_centres.php` redirige vers la connexion.

## Règles métiers appliquées
- Un centre est créé avec son adresse dans une transaction PDO.
- La relation Centre–Adresse reste 1–1 ; une adresse ne peut pas être affectée à deux centres.
- Une suppression retire le centre et son adresse liée ensemble ; elle est refusée si des réservations,
  campagnes ou comptes du personnel sont encore liés.
- Chaque centre créé depuis le Front Office est associé à son créateur dans `centres.owner_user_id`.
- L'espace Front Office liste uniquement les centres du compte connecté ; les contrôles de propriété sont aussi appliqués côté PHP pour la modification et la suppression.
- Un centre ajouté depuis le Front Office reçoit toujours le statut `pending`.
  Seul le Back Office peut valider/changer son statut.
- Les formulaires sont contrôlés côté navigateur et côté PHP.

## Git — commits significatifs à faire après vérification
Depuis le dossier du projet, dans le terminal :

```bash
git status
git add controllers/FrontAuthC.php includes/init.php frontoffice/connexion.php frontoffice/deconnexion.php frontoffice/gestion_centres.php frontoffice/partials/navbar.php
git commit -m "feat(frontoffice): ajouter connexion utilisateur et CRUD centres-adresses"

git add "database/adresse et centre11.sql" docs/
git commit -m "feat(database): ajouter comptes utilisateurs et guide de test"
```

Le GitHub Projects (Project Board) doit ensuite être mis à jour manuellement avec les tâches terminées
(connexion Front Office, CRUD Centre–Adresse, validation, règles métiers et tests).
