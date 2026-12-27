# BloodLink 809 — Installation rapide (XAMPP + VS Code)

## 1. Installer le projet

1. Extraire le dossier `bloodlink_809` dans `C:\xampp\htdocs\`.
2. Démarrer **Apache** et **MySQL** dans XAMPP.
3. Ouvrir phpMyAdmin : http://localhost/phpmyadmin.
4. Dans l’onglet **Importer**, sélectionner l’unique fichier SQL du dossier `database` :
   `C:\xampp\htdocs\bloodlink_809\database\adresse et centre11.sql`
5. Lancer l’importation. Le script crée automatiquement la base MySQL `centre_et_adrese11` et ses tables/données.

**Important :** le dossier `database` contient un seul fichier SQL à importer. Le nom technique de la base MySQL utilise des underscores (`centre_et_adrese11`) car c’est un identifiant de base de données ; le fichier d’import porte le nom lisible `adresse et centre11.sql`.

Le projet est configuré pour utiliser uniquement `centre_et_adrese11`. Si cette base existe déjà et contient ton travail, ne crée pas une autre base et ne la supprime pas. Fais une sauvegarde avant toute réimportation. Le fichier SQL unique contient aussi la table `users` et les champs de propriété des centres.

## 2. Configurer le compte administrateur

Depuis CMD :

```bat
cd C:\xampp\htdocs\bloodlink_809
C:\xampp\php\php.exe config\definir-admin.php
```

Saisir une adresse e-mail et un mot de passe de 12 à 72 caractères. La connexion MySQL par défaut est `localhost`, utilisateur `root`, mot de passe vide.

## 3. Ouvrir les interfaces

| Espace | Adresse locale |
|---|---|
| Front Office — Centres | http://localhost/bloodlink_809/frontoffice/centres.php |
| Front Office — Besoins | http://localhost/bloodlink_809/frontoffice/besoins.php |
| Back Office — Connexion | http://localhost/bloodlink_809/backoffice/connexion.php |
| phpMyAdmin | http://localhost/phpmyadmin |

## 4. Vérifier la relation Centre–Adresse

Le script de vérification est fourni séparément dans `docs/verification_relation_centre_adresse.sql`. Il est facultatif et ne fait pas partie des fichiers d’importation. Pour l’utiliser, sélectionner la base `centre_et_adrese11` dans phpMyAdmin puis exécuter son contenu.

## 5. Architecture conservée

Le projet conserve l’architecture MVC/POO : `models/`, `controllers/`, `frontoffice/` et `backoffice/`.


## Connexion et CRUD du Front Office
Consultez `docs/GUIDE_FRONT_OFFICE_CRUD.md` pour le compte de démonstration et les étapes de test du CRUD Centres–Adresses.
