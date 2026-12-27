# BloodLink 809

Projet PHP/MySQL organisé selon l’architecture MVC et la programmation orientée objet.

**Installation XAMPP :** suivre [`docs/GUIDE_INSTALLATION.md`](docs/GUIDE_INSTALLATION.md).

- Front Office : `frontoffice/`
- Back Office : `backoffice/`
- Contrôleurs : `controllers/`
- Modèles : `models/`
- **Une seule base MySQL :** `centre_et_adrese11`
- **Un seul fichier SQL à importer :** `database/adresse et centre11.sql`

Le dossier `database/` contient un seul fichier SQL d’installation. Il crée les tables du projet, y compris `users` et la colonne `centres.owner_user_id` nécessaires à la connexion Front Office et à la gestion des centres personnels. Aucun deuxième fichier de migration n’est nécessaire.

## Connexion et CRUD du Front Office
Voir `docs/GUIDE_FRONT_OFFICE_CRUD.md`.

Après connexion, un utilisateur peut créer des centres et leurs adresses liées. Il ne voit, ne modifie et ne supprime que les centres dont `owner_user_id` correspond à son identifiant. Les nouveaux centres restent en attente de validation par le Back Office.


## BloodLink 810 — Géolocalisation automatique des centres

- Dans le Front Office et le Back Office, saisir l'adresse physique puis choisir la ville.
- Après la modification de l'adresse, de la ville ou du code postal, le navigateur recherche les coordonnées du centre et remplit automatiquement les champs Latitude et Longitude.
- Le géocodage utilise le service public OpenStreetMap Nominatim : une connexion Internet est nécessaire.
- Si l'adresse n'est pas reconnue ou si le service est indisponible, les champs restent modifiables manuellement.
- Les coordonnées existantes ne sont pas écrasées à l'ouverture du formulaire d'édition ; une nouvelle recherche se déclenche si l'adresse ou la ville est modifiée.
- Aucun changement de base de données n'est nécessaire pour cette fonctionnalité.
