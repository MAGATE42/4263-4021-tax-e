# Niveau 1 — Socle (spécification à réaliser)

Contexte : application web de gestion pour une petite structure de **taxi-brousse**. Le personnel gère les lignes, les clients et les réservations ; les clients n'ont pas de compte. Le vocabulaire métier est adapté au transport.

## Contrainte de mise en œuvre (à respecter impérativement)

- **Ne pas complexifier le code.** Conserver la structure existante (Flight MVC, `Controller` / `Model` / `views`, `SimplePdo` injecté, `flightphp/session`, Twig via `$app->render()`).
- Pas de middleware supplémentaire : les contrôles d'accès se font en début de méthode de contrôleur (`requireLogin()`, `requireGestionnaire()`, `requireAdmin()`), comme déjà en place.
- Pas d'ActiveRecord, pas de Dice avancé, pas de couche d'abstraction en plus. PDO brut via `SimplePdo`, requêtes SQL directes dans les modèles.
- Toute nouvelle fonctionnalité s'ajoute **dans les fichiers existants** ou en suivant exactement le même patron (un contrôleur = un fichier, un modèle = un fichier, une vue = un fichier Twig).
- Pas de refonte : uniquement des ajouts ciblés, cohérents avec le code déjà présent.

---

## 1. Infrastructure technique

- Flight PHP en MVC (`Controller`, `Model`, `views`), Twig pour les vues.
- `SimplePdo` injecté par Dice, session `flightphp/session` injectée dans les contrôleurs.
- Middleware de sécurité existant (CSP, en-têtes HTTP) appliqué à toutes les routes.
- Layout Tax-e avec menu métier filtré par rôle et zone utilisateur (e-mail, rôle, déconnexion).
- Configuration `.env` + `config.php` alignées sur `bd/taxe.sqlite`.

## 2. Base de données

- `bd/schema.sql` : tables `user`, `client`, `ligne`, `reservation`, avec clés primaires, clés étrangères et contraintes `CHECK` (rôle valide, prix > 0, places ≥ 1, statut valide).
- `bd/seed.sql` : 1 administrateur, 2 clients, 2 lignes, 2 réservations de démonstration.
- `bd/init.php` : recrée la base depuis les deux fichiers SQL (idempotent, sauvegarde l'ancienne en `.bak`).
- Un seul fichier de base : `bd/taxe.sqlite`, créé par script.

## 3. Authentification

- **Inscription** `/register` : validation (e-mail, mot de passe ≥ 8 caractères, confirmation identique), `password_hash`, **rôle forcé `utilisateur`** côté serveur.
- **Connexion** `/login` : `password_verify`, création de session (`user_id`, `role`, `email`).
- **Déconnexion** `/logout` : destruction de session, redirection vers `/login`.
- Aucune donnée métier accessible sans session.

## 4. Gestion des rôles

### Les 4 rôles

| Rôle | Métier | Compte |
|---|---|---|
| **Visiteur** | Non connecté | Non |
| **Utilisateur** | Agent de guichet | Oui (inscription, rôle forcé) |
| **Gestionnaire** | Responsable d'agence | Oui (promu par l'administrateur) |
| **Administrateur** | Responsable des comptes | Oui (compte seedé) |

### Matrice des droits

| Page / action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Accueil `/` | ✅ | ✅ | ✅ | ✅ |
| Inscription / Connexion | ✅ | ❌ | ❌ | ❌ |
| Déconnexion | ❌ | ✅ | ✅ | ✅ |
| Tableau de bord `/dashboard` | ❌ → login | ✅ | ✅ | ✅ |
| Liste et détail des clients | ❌ → login | ✅ | ✅ | ✅ |
| Créer / modifier un client | ❌ → login | ✅ | ✅ | ✅ |
| Supprimer un client (avec confirmation) | ❌ → login | ✅ | ✅ | ✅ |
| Consulter les lignes | ❌ → login | ✅ (lecture) | ✅ | ✅ |
| Créer / modifier / supprimer une ligne | ❌ → login | ❌ **403** | ✅ | ✅ |
| Liste et détail des réservations | ❌ → login | ✅ | ✅ | ✅ |
| Créer une réservation | ❌ → login | ✅ | ✅ | ✅ |
| Modifier **ses** réservations | ❌ → login | ✅ | ✅ | ✅ |
| Modifier les réservations **d'un autre** | ❌ → login | ❌ **403** | ✅ | ✅ |
| Annuler une réservation | ❌ → login | ❌ **403** | ✅ | ✅ |
| Profil `/profil` | ❌ → login | ✅ (le sien) | ✅ (le sien) | ✅ (le sien) |
| Admin utilisateurs `/admin/utilisateurs` | ❌ → login | ❌ **403** | ❌ **403** | ✅ |
| Changer un rôle | ❌ | ❌ **403** | ❌ **403** | ✅ (sauf le sien) |
| Corbeille admin | ❌ | ❌ **403** | ❌ **403** | ✅ |
| Suppression définitive | ❌ | ❌ **403** | ❌ **403** | ✅ |

### Détail par rôle

**Visiteur**
- Peut : consulter l'accueil, s'inscrire, se connecter.
- Ne peut pas : accéder à toute page interne (redirection `/login`), voir des données, effectuer une action.

**Utilisateur (agent de guichet)**
- Peut : gérer les clients (créer, modifier, supprimer avec confirmation), créer et modifier **ses propres** réservations, consulter les lignes en lecture, consulter le tableau de bord, modifier son profil.
- Ne peut pas : créer/modifier/supprimer une ligne (403), modifier ou annuler la réservation d'un autre agent (403), accéder à l'administration des comptes (403), supprimer définitivement (403).

**Gestionnaire (responsable d'agence)**
- Peut : tout ce que fait l'utilisateur, **plus** : créer/modifier/supprimer les lignes et leurs tarifs, modifier et annuler **toutes** les réservations, accéder au tableau de bord complet.
- Ne peut pas : gérer les comptes utilisateurs (403), changer un rôle (403), supprimer définitivement (403).

**Administrateur**
- Peut : tout, **plus** : gérer les comptes (`/admin/utilisateurs`), changer les rôles, accéder à la corbeille, effectuer une suppression définitive.
- Ne peut pas : retirer le dernier rôle administrateur (garde-fou), modifier son propre rôle (garde-fou).

### Règles de sécurité à appliquer

| Règle | Comportement attendu |
|---|---|
| Inscription → rôle forcé `utilisateur` | Le rôle n'est jamais lu depuis le formulaire |
| Accès page protégée sans session | Redirection vers `/login` |
| Accès page réservée à un rôle supérieur | Page **403** |
| Modification d'une ressource d'autrui | **403** (via `created_by`) |
| Suppression d'un client avec réservations actives | **Bloquée**, message explicite |
| Suppression d'une ligne utilisée par des réservations | **Bloquée** |
| Rétrogradation du dernier administrateur | **Bloquée** (anti-verrouillage) |
| Modification de son propre rôle | **Bloquée** (case désactivée + contrôle serveur) |
| Champ `role` injecté dans une requête de profil | **Ignoré** (non lu) |
| Suppression définitive | **403** pour Utilisateur et Gestionnaire |

### Où les droits doivent être vérifiés

| Niveau | Mécanisme | Fichier concerné |
|---|---|---|
| Authentification | `requireLogin()` en début de méthode | `ClientController`, `LigneController`, `ReservationController`, `DashboardController`, `ProfilController` |
| Rôle minimal | `requireGestionnaire()` ou `requireAdmin()` | `LigneController`, `AdminUserController` |
| Propriété d'une ressource | comparaison `created_by` avec `session->get('user_id')` | `ReservationController` |
| Rendu conditionnel du menu | `session_user.role` dans le layout | `app/views/layout.twig` |

**Principe** : le menu masque ce qui n'est pas autorisé (confort visuel), mais la protection réelle est côté serveur, en début de méthode de contrôleur. Masquer un lien ne protège rien : un utilisateur peut saisir l'URL directement.

## 5. Gestion des clients

- Liste `/clients` : pagination serveur, recherche par nom/téléphone, état vide.
- Détail `/clients/:id` avec 404 si inexistant.
- Création et modification avec validation serveur (nom et téléphone obligatoires, e-mail valide si présent), saisie conservée en cas d'erreur, message d'erreur près du champ.
- Suppression avec confirmation, **bloquée** si le client a des réservations actives.
- Aucune trace technique affichée à l'utilisateur.

## 6. Livrables

- `README` : installation, initialisation de la base, compte de démonstration (`admin@tax-e.mg` / `admin123`), procédure de réinitialisation.
- `bd/schema.sql` et `bd/seed.sql` versionnés.

---

## Scénario de démonstration niveau 1 à faire passer

1. S'inscrire → compte créé avec rôle `utilisateur`.
2. Se connecter → session créée, arrivée sur `/clients`.
3. Créer un client avec une erreur volontaire (téléphone vide) → message d'erreur, saisie conservée → corriger → client créé.
4. Modifier un client → modification enregistrée.
5. Supprimer un client sans réservation avec confirmation → disparaît de la liste.
6. Tenter de supprimer un client avec réservations → message « Impossible : ce client a des réservations ».
7. Tenter d'accéder à `/admin/utilisateurs` avec le compte utilisateur → page **403**.
8. Tenter d'accéder à `/lignes/new` avec le compte utilisateur → page **403**.
9. Se connecter en administrateur (`admin@tax-e.mg` / `admin123`) → accès à `/admin/utilisateurs`.
10. Tenter de retirer son propre rôle → action bloquée.
11. Se déconnecter → redirection vers `/login`.

