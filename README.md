# Tax-e

Application de gestion pour une agence de taxi-brousse : clients, lignes, réservations et comptes du personnel.

Pour un tutoriel détaillé de première installation, de lancement et des commandes Runway, consultez [GUIDE_DEMARRAGE.md](GUIDE_DEMARRAGE.md).

## Installation

Prérequis : PHP 8.0 ou supérieur avec PDO SQLite, Composer et l’extension `pdo_sqlite` activée.

Depuis la racine du projet :

```powershell
composer install
Copy-Item .env.example .env
Copy-Item app/config/config_sample.php app/config/config.php
php bd/init.php
composer start
```

Ouvrir ensuite `http://localhost:8000`. Si `.env` ou `app/config/config.php` existent déjà, ne les remplacez pas ; vérifiez que le chemin SQLite est `bd/taxe.sqlite`.

La configuration SQLite par défaut de `.env.example` et `app/config/config_sample.php` cible `bd/taxe.sqlite`. Les variables d’environnement non vides remplacent les valeurs de `config.php`.

## Compte de démonstration

- E-mail : `admin@tax-e.mg`
- Mot de passe : `admin123`

Le compte est créé par `bd/seed.sql`. Les inscriptions ordinaires créent toujours un compte `utilisateur` ; seul un administrateur peut promouvoir un compte.

## Réinitialisation de la base

Exécuter à nouveau `php bd/init.php`. Le script recrée la base avec `bd/schema.sql` et `bd/seed.sql` ; l’ancienne base est sauvegardée dans `bd/taxe.sqlite.bak`. Si ce fichier existe déjà, il est conservé sous un nom horodaté avant la nouvelle sauvegarde. La réinitialisation remplace les données actives par les données de démonstration.

## Vérification

```powershell
composer test
composer analyse
```

