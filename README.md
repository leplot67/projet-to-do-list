# Ma liste de tâches

Application web de gestion de tâches réalisée en PHP et MySQL. Un utilisateur peut créer ses listes, y organiser ses tâches et suivre leur avancement.

## Fonctionnalités

- Inscription, connexion et déconnexion.
- Tableau de bord personnel : nombre de listes et tâches à faire, en cours et terminées.
- Affichage des cinq tâches à faire les plus proches, avec leur échéance.
- Création, renommage et suppression de listes.
- Création et suppression de tâches, modification de leur statut et de leur priorité.
- Date d’échéance obligatoire à la création d’une tâche, modifiable ensuite.
- Filtres de tâches par statut et priorité, et filtres de listes par avancement ou priorité importante.
- Protection des formulaires par jeton CSRF, mots de passe hachés et requêtes préparées PDO.

## Prérequis

- PHP avec les extensions `PDO` et `pdo_mysql`.
- MySQL ou MariaDB.
- Un serveur web compatible PHP, par exemple Apache via WampServer.

## Installation avec WampServer

1. Placez le projet dans le dossier web, par exemple `C:\wamp64\www\projet-to-do-list`.
2. Démarrez Apache et MySQL depuis WampServer.
3. Dans phpMyAdmin, importez le fichier `sql/bdd.sql`. Il crée la base `to_do_list` et les tables nécessaires.
4. Vérifiez les paramètres de connexion dans `connect.php`. Par défaut, l’application utilise `localhost`, la base `to_do_list`, l’utilisateur MySQL `root` et un mot de passe vide. Adaptez-les à votre installation.
5. Ouvrez [http://localhost/projet-to-do-list/accueil.php](http://localhost/projet-to-do-list/accueil.php), puis créez un compte.

Le fichier `sql/donneesexemple.sql` contient des données de démonstration facultatives à importer après le schéma, dans une base de développement. Il insère des comptes et des tâches de test ; créez votre propre compte pour vous connecter à l’application.

> Les identifiants MySQL par défaut conviennent uniquement à un environnement local de développement. Configurez un compte MySQL dédié et un mot de passe robuste avant tout déploiement.

## Organisation des fichiers

| Fichier / dossier | Rôle |
| --- | --- |
| `accueil.php` | Accueil et tableau de bord de l’utilisateur connecté |
| `liste.php` | Gestion des listes, tâches et filtres |
| `inscription.php` | Création de compte |
| `connexion.php` | Connexion |
| `deconnexion.php` | Déconnexion |
| `auth.php` | Sessions, messages temporaires, jetons CSRF et contrôles d’accès |
| `connect.php` | Connexion PDO à MySQL |
| `css/style.css` | Styles de l’application |
| `sql/bdd.sql` | Création de la base et des tables |
| `sql/donneesexemple.sql` | Données de démonstration facultatives |

## Modèle de données

- `utilisateur` : comptes et mots de passe hachés.
- `liste` : listes appartenant à un utilisateur.
- `tache` : tâches appartenant à une liste, avec priorité, statut et échéance.

Les statuts possibles sont `a_faire`, `en_cours` et `terminee`. Les priorités possibles sont `basse`, `moyenne` et `haute`.
