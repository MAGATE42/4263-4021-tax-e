# Guide de démarrage de Tax-e

Ce guide explique comment installer, lancer et utiliser l’application Tax-e sous Windows. Les commandes sont à exécuter dans PowerShell, depuis le dossier principal du projet, celui qui contient `composer.json` et le fichier `runway`.

## 1. À quoi sert le projet ?

Tax-e est une application web de gestion pour une agence de taxi-brousse. Le personnel connecté peut gérer les clients, les lignes, les réservations et son profil. Les droits dépendent du rôle du compte :

- `utilisateur` : agent de guichet ; gère les clients et ses propres réservations, consulte les lignes.
- `gestionnaire` : responsable d’agence ; peut aussi gérer les lignes et toutes les réservations.
- `administrateur` : gère aussi les comptes et la corbeille.

Les visiteurs peuvent voir l’accueil, s’inscrire et se connecter. Une inscription crée toujours un compte `utilisateur` ; elle ne connecte pas automatiquement le nouvel agent. Après l’inscription, connectez-vous avec les identifiants choisis.

## 2. Prérequis

- Windows et PowerShell.
- PHP 8.0 ou plus récent.
- L’extension PHP `pdo_sqlite` activée. Elle permet à PHP d’accéder à la base SQLite.
- Composer, qui installe les bibliothèques PHP du projet.

Pour vérifier que PHP et Composer sont accessibles dans le terminal :

```powershell
php -v
composer --version
```

Pour vérifier que SQLite est disponible dans PHP :

```powershell
php -m | Select-String -Pattern 'PDO|pdo_sqlite|sqlite3'
```

La sortie doit notamment contenir `PDO` et `pdo_sqlite`. Si ce n’est pas le cas, activez `pdo_sqlite` dans le `php.ini` utilisé par le terminal, puis ouvrez un nouveau terminal.

## 3. Installation initiale

Ouvrez PowerShell dans le dossier du projet. Si vous êtes ailleurs, adaptez le chemin de cette commande :

```powershell
Set-Location 'D:\S5\Harinala\portfolio\a-faire\tax-e\4263-4021-tax-e'
```

Installez les dépendances PHP :

```powershell
composer install
```

`composer install` lit `composer.json` et `composer.lock`, puis installe les bibliothèques dans `vendor/`. Il faut normalement le refaire après avoir récupéré une nouvelle copie du projet ou quand les dépendances ont changé, pas à chaque démarrage.

Préparez les fichiers de configuration locaux, uniquement s’ils n’existent pas déjà :

```powershell
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
if (-not (Test-Path app/config/config.php)) { Copy-Item app/config/config_sample.php app/config/config.php }
```

`.env` et `app/config/config.php` sont des fichiers locaux. Ne les écrasez pas s’ils contiennent déjà vos réglages. La configuration par défaut utilise SQLite à `bd/taxe.sqlite`.

## 4. Créer la base de démonstration

Pour une première installation, lancez :

```powershell
php bd/init.php
```

Ce script lit `bd/schema.sql` et `bd/seed.sql` :

- `schema.sql` crée les tables, les relations entre elles et les contraintes de données.
- `seed.sql` insère des données de démonstration, dont le compte administrateur, deux clients, deux lignes et deux réservations.
- La base créée est `bd/taxe.sqlite`.

Si une base existe déjà, le script la sauvegarde dans `bd/taxe.sqlite.bak`, puis crée une nouvelle base de démonstration. Si une sauvegarde `.bak` existe déjà, elle est conservée dans un fichier horodaté. **Cette commande remplace les données actuellement utilisées** : ne la relancez pas pour une simple mise à jour si vous souhaitez conserver les données.

## 5. Différence entre `init.php` et `runway migrate`

Ces commandes ne sont pas interchangeables.

### `php bd/init.php`

À utiliser pour créer une nouvelle base de démonstration ou la réinitialiser. Elle recrée toutes les tables et recharge les données du seed. Elle remplace la base active, après en avoir fait une sauvegarde.

### `php runway migrate`

À utiliser pour appliquer les changements de structure nécessaires à une base qui existe déjà, sans supprimer ses données. Le mot anglais *migration* désigne ici un fichier SQL qui modifie progressivement la structure de la base.

Runway est l’outil en ligne de commande fourni par FlightPHP. La commande :

1. lit `.env` et `app/config/config.php` pour connaître la base active ;
2. lit les fichiers SQL de `migrations/` adaptés au moteur configuré ;
3. applique ceux qui n’ont pas encore été exécutés ;
4. note leurs noms dans la table technique `_migrations` pour ne pas les rejouer.

Par exemple, la migration `20261208000000_add_reservation_ownership_and_user_trash.sql` ajoute le propriétaire aux réservations et la date de mise en corbeille aux utilisateurs. Les réservations déjà présentes sont conservées et attribuées à l’administrateur existant.

**Pour une installation neuve**, exécutez `php bd/init.php` : cette initialisation comprend déjà le schéma actuel et marque cette migration comme appliquée. Il n’est donc pas nécessaire de lancer immédiatement `php runway migrate`.

**Pour mettre à niveau une ancienne base existante**, faites d’abord une copie de sauvegarde, puis exécutez `php runway migrate`. Cela ne réinitialise pas la base. Pour voir les commandes Runway disponibles :

```powershell
php runway --help
```

Ne modifiez pas ou ne supprimez pas manuellement la table `_migrations` pour « relancer » une migration. Cela peut faire exécuter deux fois des changements incompatibles.

## 6. Lancer l’application

Depuis la racine du projet :

```powershell
composer start
```

Ouvrez ensuite cette adresse dans votre navigateur :

```text
http://localhost:8000
```

`composer start` lance le serveur web PHP de développement et sert les fichiers du dossier `public/`. Gardez le terminal ouvert pendant que vous utilisez le site. Pour arrêter le serveur, revenez dans ce terminal et appuyez sur `Ctrl+C`.

Ce serveur est destiné au développement local, pas à héberger l’application en production.

### Si le port 8000 est déjà utilisé

Arrêtez l’autre serveur avec `Ctrl+C`, ou démarrez Tax-e temporairement sur un autre port :

```powershell
php -S localhost:8001 -t public
```

Dans ce cas, ouvrez `http://localhost:8001`.

## 7. Se connecter et essayer l’application

Compte administrateur créé par le seed :

- Adresse e-mail : `admin@tax-e.mg`
- Mot de passe : `admin123`

Après connexion, l’application ouvre la liste des clients. Vous pouvez ensuite parcourir le tableau de bord, les clients, les lignes, les réservations, le profil, puis la gestion des utilisateurs et la corbeille avec le compte administrateur.

Pour tester le rôle d’agent, inscrivez une nouvelle adresse e-mail depuis `/register`. Cette inscription crée un compte `utilisateur`. Pour lui donner le rôle `gestionnaire`, connectez-vous ensuite comme administrateur et changez son rôle dans `/admin/utilisateurs`.

Les URL importantes sont :

- `/` : accueil public.
- `/register` et `/login` : inscription et connexion.
- `/clients`, `/lignes`, `/reservations` : gestion métier, après connexion.
- `/profil` : informations et mot de passe du compte connecté.
- `/admin/utilisateurs` et `/admin/corbeille` : réservés à l’administrateur.

Les actions qui modifient les données utilisent des formulaires POST protégés par un jeton CSRF. La déconnexion se fait également par formulaire POST ; utilisez le bouton « Déconnexion » dans le menu.

## 8. Vérifier le projet après une modification

Lancer uniquement les tests PHPUnit :

```powershell
composer test
```

Lancer uniquement l’analyse statique PHPStan :

```powershell
composer analyse
```

Lancer les deux contrôles à la suite :

```powershell
composer check
```

Les tests vérifient notamment les règles de réservation, la migration, l’initialisation de la base, les formulaires Twig et la protection CSRF. PHPStan signale des problèmes de types ou d’appels de méthodes avant l’exécution.

## 9. Fichiers utiles à connaître

- `app/Controller/` : actions qui répondent aux pages et formulaires.
- `app/Model/` : requêtes SQL utilisées par les contrôleurs.
- `app/views/` : pages HTML écrites avec Twig.
- `app/config/routes.php` : association des URL aux méthodes des contrôleurs.
- `app/config/services.php` : connexion des services, de Twig, de la session et de la base.
- `app/config/config.php` : configuration locale de l’application.
- `.env` : configuration locale qui peut remplacer certaines valeurs de `config.php`.
- `bd/schema.sql` et `bd/seed.sql` : schéma initial et données de démonstration.
- `bd/init.php` : création ou réinitialisation de la base.
- `migrations/` : changements progressifs de base appliqués par Runway.
- `public/` : point d’entrée et fichiers publics du site.

## 10. Dépannage rapide

**`composer` ou `php` n’est pas reconnu** : installez l’outil correspondant ou ajoutez-le au `PATH` Windows, puis ouvrez un nouveau terminal.

**Erreur indiquant que SQLite n’est pas disponible** : vérifiez que `pdo_sqlite` est activé pour la version de PHP utilisée par PowerShell. Il peut exister plusieurs installations de PHP sur la machine.

**La base ou les tables sont introuvables** : vérifiez que `.env` contient `DB_DRIVER=sqlite` et `DB_SQLITE_PATH=bd/taxe.sqlite`, puis vérifiez `database.file_path` dans `app/config/config.php`. Pour créer la base de démonstration manquante, lancez `php bd/init.php`.

**Une migration échoue avec une colonne déjà existante** : ne supprimez pas immédiatement la base. Vérifiez d’abord si elle a été initialisée par `php bd/init.php` et consultez la table `_migrations`. La base initialisée avec le schéma actuel marque déjà la migration fournie comme appliquée.

**Une page renvoie 403** : le compte est connecté mais son rôle n’autorise pas l’action. Par exemple, seuls les gestionnaires et administrateurs peuvent modifier les lignes ; seul l’administrateur gère les comptes.

**Vous voulez repartir des données de démonstration** : sauvegardez d’abord `bd/taxe.sqlite`, puis utilisez `php bd/init.php`. Cette opération remplace les données de travail.