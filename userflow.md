# User flow complet de Tax-e

Ce document décrit le parcours de bout en bout des personnes qui utilisent Tax-e, depuis l’arrivée sur le site jusqu’à la déconnexion. Il précise les pages concernées, les actions disponibles et les réactions attendues selon le rôle.

## 1. Acteurs et rôles

| Acteur | Comment l’obtenir | Accès principal |
|---|---|---|
| Visiteur | Arrive sans session | Accueil, inscription et connexion |
| Utilisateur | S’inscrit ; le rôle est imposé côté serveur | Clients, lignes en lecture, réservations personnelles, tableau de bord et profil |
| Gestionnaire | Compte utilisateur promu par un administrateur | Fonctions utilisateur, gestion des lignes et toutes les réservations |
| Administrateur | Compte de démonstration ou rôle attribué par un autre administrateur | Fonctions gestionnaire, comptes, rôles, corbeille et suppression définitive |
| Client transporté | N’a pas de compte dans Tax-e | Ses informations sont saisies et consultées par le personnel dans les pages Clients |

Le menu affiché dans le layout dépend du rôle. Il facilite la navigation, mais l’autorisation est toujours vérifiée côté serveur : connaître une URL ne donne pas le droit d’y accéder.

## 2. Vue d’ensemble

```mermaid
flowchart TD
    A[Visiteur : /] --> B{Compte existant ?}
    B -->|Non| C[/register : inscription/]
    C --> D[/login : connexion manuelle/]
    B -->|Oui| D
    D -->|Identifiants invalides| D
    D -->|Connexion réussie| E[/clients : espace de travail/]
    E --> F[Clients]
    E --> G[Lignes]
    E --> H[Réservations]
    E --> I[Tableau de bord]
    E --> J[Profil]
    G -->|Gestionnaire ou administrateur| K[Créer, modifier ou supprimer une ligne]
    H --> L[Créer ou consulter une réservation]
    L -->|Propriétaire| M[Modifier sa réservation]
    L -->|Gestionnaire ou administrateur| N[Modifier ou annuler toute réservation]
    E -->|Administrateur| O[/admin/utilisateurs/]
    O --> P[Changer un rôle ou mettre un compte à la corbeille]
    P --> Q[/admin/corbeille/]
    Q --> R[Restaurer ou supprimer définitivement]
    E --> S[POST /logout : déconnexion]
    S --> T[/login : session terminée/]
```

## 3. Parcours chronologique principal

### Étape 1 : arrivée sur le site

**Page :** `/` — Accueil public (`welcome.twig`).

- Le visiteur découvre l’application et peut choisir **Connexion** ou **Inscription**.
- Il ne voit aucune donnée métier.
- Un utilisateur déjà connecté conserve l’accès à l’accueil et retrouve le menu de son rôle.

### Étape 2 : inscription d’un agent

**Pages :** `/register` (formulaire), puis POST `/register` (traitement).

1. Le visiteur saisit son e-mail, son mot de passe et sa confirmation.
2. Le serveur vérifie que l’e-mail est valide et non utilisé, que le mot de passe contient au moins 8 caractères et que les deux mots de passe correspondent.
3. Le mot de passe est enregistré sous forme hachée. Le rôle n’est jamais pris depuis le formulaire : le compte reçoit obligatoirement `utilisateur`.
4. En cas d’erreur, la page d’inscription réapparaît avec l’e-mail conservé et les erreurs près des champs.
5. En cas de succès, l’application redirige vers `/login`. L’inscription ne connecte pas l’agent automatiquement.

### Étape 3 : connexion

**Pages :** `/login` (formulaire), puis POST `/login` (traitement).

1. L’utilisateur entre son e-mail et son mot de passe.
2. Le serveur retrouve le compte actif et vérifie le mot de passe avec son hash.
3. Si les identifiants sont invalides, le message d’erreur s’affiche sur `/login` et l’e-mail reste prérempli.
4. Si la connexion réussit, la session enregistre l’identifiant, le rôle et l’e-mail, puis l’utilisateur arrive sur `/clients`.
5. Un utilisateur déjà connecté qui ouvre `/login` ou `/register` est renvoyé vers `/clients`.

### Étape 4 : espace de travail

**Page :** `/clients` — première page après connexion.

Depuis le menu, l’utilisateur peut ouvrir :

- `/dashboard` : indicateurs d’activité ;
- `/clients` : liste et gestion des clients ;
- `/lignes` : lignes et tarifs ;
- `/reservations` : réservations ;
- `/profil` : informations et mot de passe du compte ;
- `/admin/utilisateurs` et `/admin/corbeille` : visibles seulement pour l’administrateur.

Tout accès direct à une page interne sans session redirige vers `/login`.

## 4. Parcours Clients

**Pages et actions :**

| Étape | URL / page | Action |
|---|---|---|
| Liste | GET `/clients` | Parcourir les clients, voir les liens vers leur fiche et leurs actions |
| Recherche | GET `/clients?q=...` | Rechercher par nom ou téléphone |
| Pagination | GET `/clients?page=...&q=...` | Changer de page en conservant la recherche |
| Nouveau client | GET `/clients/new` | Ouvrir le formulaire vierge |
| Enregistrement | POST `/clients` | Valider puis créer le client |
| Fiche | GET `/clients/{id}` | Lire les coordonnées d’un client |
| Modification | GET `/clients/{id}/edit`, puis POST `/clients/{id}` | Charger et enregistrer les changements |
| Suppression | POST `/clients/{id}/delete` | Demander confirmation, puis supprimer si autorisé par les règles métier |

**Branches et résultats :**

- Nom et téléphone sont obligatoires ; l’e-mail est facultatif, mais doit être valide s’il est renseigné.
- Une erreur de validation conserve les valeurs saisies et présente le message près du champ concerné.
- Un client inexistant ouvre la page 404 (`errors/404.twig`).
- Un client ayant au moins une réservation non annulée ne peut pas être supprimé ; l’application revient à la liste avec le message explicite.
- Les réservations déjà annulées ne bloquent pas la suppression du client.
- Après une création, modification ou suppression réussie, retour à `/clients` avec un message de confirmation.

**Rôles :** utilisateur, gestionnaire et administrateur. Les visiteurs sont redirigés vers `/login`.

## 5. Parcours Lignes et tarifs

**Pages et actions :**

| Étape | URL / page | Action |
|---|---|---|
| Liste | GET `/lignes` | Consulter départ, arrivée, prix et durée |
| Nouvelle ligne | GET `/lignes/new` | Ouvrir le formulaire |
| Enregistrement | POST `/lignes` | Créer une ligne après validation |
| Modification | GET `/lignes/{id}/edit`, puis POST `/lignes/{id}` | Modifier le trajet, le prix ou la durée |
| Suppression | POST `/lignes/{id}/delete` | Supprimer une ligne inutilisée |

- Tous les utilisateurs connectés peuvent consulter `/lignes`.
- Seuls les gestionnaires et administrateurs peuvent créer, modifier ou supprimer une ligne.
- Un utilisateur qui demande une action réservée reçoit une page 403 (`errors/403.twig`).
- Départ et arrivée sont obligatoires ; le prix doit être numérique et strictement supérieur à zéro.
- Une ligne liée à une réservation ne peut pas être supprimée ; la liste affiche le motif.
- Une ligne inexistante lors d’une modification ou suppression produit une page 404.

## 6. Parcours Réservations

**Pages et actions :**

| Étape | URL / page | Action |
|---|---|---|
| Liste | GET `/reservations` | Voir les réservations et leurs actions permises |
| Filtrage | GET `/reservations?statut=...` | Filtrer par attente, confirmée ou annulée |
| Détail | GET `/reservations/{id}` | Consulter client, trajet, places, statut et total |
| Nouvelle réservation | GET `/reservations/new` | Choisir le client, la ligne et le nombre de places |
| Enregistrement | POST `/reservations` | Créer la réservation ; le serveur note son propriétaire (`created_by`) |
| Modification | GET `/reservations/{id}/edit`, puis POST `/reservations/{id}` | Modifier les champs autorisés selon le rôle |
| Annulation | POST `/reservations/{id}/delete` | Passer le statut à annulée ; l’enregistrement est conservé |

**Règles de parcours :**

- Un utilisateur, gestionnaire ou administrateur connecté peut créer une réservation.
- Le propriétaire est défini par le serveur à partir de la session ; il n’est pas choisi dans le formulaire.
- Un utilisateur peut modifier uniquement ses propres réservations. Modifier celle d’un autre agent entraîne une 403.
- Un utilisateur ne peut pas annuler une réservation. Les contrôles serveur refusent aussi une tentative d’envoyer `statut=annulee` en contournant l’interface.
- Les gestionnaires et administrateurs peuvent modifier ou annuler les réservations de tous les agents.
- Une réservation déjà annulée ne peut plus être modifiée par son propriétaire.
- Client et ligne doivent exister ; le nombre de places doit être un entier supérieur ou égal à 1 ; le statut doit être reconnu.
- Un identifiant de réservation inexistant produit une 404.
- L’annulation modifie le statut, mais ne supprime pas l’historique.

## 7. Parcours Tableau de bord

**Page :** GET `/dashboard`.

- Accessible aux trois rôles connectés : utilisateur, gestionnaire et administrateur.
- Présente les indicateurs métier calculés à partir des données, notamment réservations, chiffre d’affaires non annulé et clients.
- Un visiteur est redirigé vers `/login`.

## 8. Parcours Profil

**Pages et actions :**

| Étape | URL / page | Action |
|---|---|---|
| Profil | GET `/profil` | Voir les informations du compte connecté |
| Modifier l’e-mail | POST `/profil/infos` | Enregistrer un e-mail valide et non utilisé |
| Changer le mot de passe | POST `/profil/password` | Vérifier le mot de passe actuel et enregistrer le nouveau hash |

- Chaque utilisateur ne modifie que son propre profil.
- Le champ `role` envoyé artificiellement dans le formulaire est ignoré ; seul l’administrateur peut changer un rôle depuis son interface dédiée.
- Le nouveau mot de passe doit contenir au moins 8 caractères et le mot de passe actuel doit être correct.
- Les formulaires affichent un message de succès ou une erreur sur `/profil`.
- Un visiteur est redirigé vers `/login`.

## 9. Parcours Administration des comptes

**Accès :** administrateur uniquement. Les pages sont `/admin/utilisateurs` et `/admin/corbeille`.

### 9.1 Liste et changement de rôle

**Page :** GET `/admin/utilisateurs`.

- Affiche les comptes actifs et leur rôle.
- Pour un autre compte, changer le rôle via POST `/admin/utilisateurs/{id}/role` : `utilisateur`, `gestionnaire` ou `administrateur`.
- Le rôle personnel de l’administrateur est désactivé dans l’interface et protégé côté serveur : une tentative directe reçoit une 403.
- Le dernier administrateur actif ne peut pas être rétrogradé.
- Un rôle non reconnu ou un compte inexistant entraîne un message d’erreur et un retour à la liste.
- Les visiteurs sont redirigés vers `/login`. Les utilisateurs et gestionnaires reçoivent une 403.

### 9.2 Mise en corbeille

**Action :** POST `/admin/utilisateurs/{id}/delete` depuis `/admin/utilisateurs`.

- Une confirmation est demandée avant envoi.
- Le compte est marqué supprimé logiquement (`deleted_at`) et disparaît de la liste active.
- L’administrateur ne peut pas se mettre lui-même en corbeille, et le dernier administrateur ne peut pas être retiré.
- Le compte placé en corbeille ne peut plus ouvrir de session active ; un rôle mis à jour est relu depuis la base lors des contrôles protégés.

### 9.3 Corbeille, restauration et suppression définitive

**Page :** GET `/admin/corbeille`.

- **Restaurer :** POST `/admin/corbeille/{id}/restore` remet le compte dans la liste active.
- **Supprimer définitivement :** POST `/admin/corbeille/{id}/delete`, avec confirmation, supprime le compte de la base.
- La suppression définitive est une action irréversible réservée à l’administrateur.
- Un utilisateur ou gestionnaire qui tente d’ouvrir ces pages/actions reçoit une 403 ; un visiteur est renvoyé vers `/login`.

## 10. Sécurité commune aux formulaires

- Toutes les opérations qui changent l’état passent par des formulaires POST, notamment création, modification, suppression, annulation, changement de rôle et déconnexion.
- Chaque formulaire porte un jeton CSRF de session. Un POST sans jeton valide est rejeté avec une réponse 403.
- La confirmation d’une suppression ou annulation est une étape d’interface ; elle ne remplace ni le contrôle du rôle, ni le jeton CSRF, ni la validation serveur.
- Les informations saisies sont rendues par Twig avec échappement automatique.
- Les en-têtes de sécurité et la politique CSP sont appliqués par le middleware existant sur les routes.

## 11. Erreurs et retours transversaux

| Situation | Résultat attendu | Page concernée |
|---|---|---|
| Visiteur accède à une page interne | Redirection vers `/login` | Connexion |
| Rôle insuffisant | Réponse HTTP 403 et message explicatif | `errors/403.twig` |
| Ressource inexistante | Réponse HTTP 404 et message explicatif | `errors/404.twig` |
| Données de formulaire invalides | Formulaire réaffiché, valeurs conservées et erreurs de champ | Formulaire de la fonctionnalité |
| Opération réussie | Redirection vers la liste ou le profil avec message flash | Page de destination |
| Jeton CSRF manquant ou faux | Requête POST rejetée avec 403 | Réponse de sécurité |
| Compte supprimé ou mis en corbeille encore présent en session | Session effacée et redirection vers `/login` | Connexion |

## 12. Parcours de démonstration complet

1. Visiteur ouvre `/`.
2. Il va sur `/register`, crée un compte et constate que son rôle est `utilisateur`.
3. Il se connecte sur `/login` et arrive sur `/clients`.
4. Il crée un client avec un téléphone vide : le formulaire conserve les champs et indique l’erreur.
5. Il corrige le téléphone et crée le client.
6. Il ouvre la fiche du client, revient à la liste et modifie ses coordonnées.
7. Il supprime un client sans réservation active après confirmation.
8. Il tente de supprimer un client avec réservation active et voit le message de blocage.
9. Il consulte `/lignes` en lecture, puis tente `/lignes/new` : l’application répond 403.
10. Il crée une réservation, la consulte dans `/reservations`, ouvre son détail et la modifie.
11. Il tente de modifier une réservation créée par un autre agent : l’application répond 403.
12. Il tente d’annuler une réservation : l’application répond 403.
13. Il consulte `/dashboard` et modifie son propre `/profil`.
14. Il tente `/admin/utilisateurs` : l’application répond 403.
15. Il se déconnecte via le bouton du menu et revient à `/login`.
16. Il se connecte avec le compte administrateur `admin@tax-e.mg`.
17. Il ouvre `/admin/utilisateurs`, promeut un compte en gestionnaire et vérifie que son propre rôle ne peut pas être modifié.
18. Il met un autre compte en corbeille, vérifie `/admin/corbeille`, puis le restaure ou le supprime définitivement selon le scénario.
19. Il se déconnecte ; la session est terminée et l’application revient à `/login`.

## 13. Plan des pages de l’application

| Page | URL | Accès | Fonction |
|---|---|---|---|
| Accueil | `/` | Public | Présentation et entrée dans l’application |
| Inscription | `/register` | Visiteur | Créer un compte utilisateur |
| Connexion | `/login` | Visiteur | Ouvrir une session |
| Déconnexion | POST `/logout` | Session ouverte | Fermer la session |
| Tableau de bord | `/dashboard` | Connecté | Voir les indicateurs d’activité |
| Liste clients | `/clients` | Connecté | Recherche, pagination et actions client |
| Nouveau client | `/clients/new` | Connecté | Saisir un client |
| Fiche client | `/clients/{id}` | Connecté | Voir un client |
| Modifier client | `/clients/{id}/edit` | Connecté | Modifier ses coordonnées |
| Liste des lignes | `/lignes` | Connecté | Consulter trajets et tarifs |
| Nouvelle ligne | `/lignes/new` | Gestionnaire, administrateur | Créer un trajet |
| Modifier ligne | `/lignes/{id}/edit` | Gestionnaire, administrateur | Modifier un trajet ou tarif |
| Liste réservations | `/reservations` | Connecté | Consulter et filtrer les réservations |
| Détail réservation | `/reservations/{id}` | Connecté | Voir une réservation |
| Nouvelle réservation | `/reservations/new` | Connecté | Créer une réservation |
| Modifier réservation | `/reservations/{id}/edit` | Propriétaire, gestionnaire, administrateur | Modifier selon les droits |
| Profil | `/profil` | Connecté | Modifier ses informations et son mot de passe |
| Gestion utilisateurs | `/admin/utilisateurs` | Administrateur | Voir comptes et changer les rôles |
| Corbeille | `/admin/corbeille` | Administrateur | Restaurer ou supprimer définitivement |
| Accès refusé | `errors/403.twig` | Résultat d’un refus | Expliquer l’insuffisance de droits |
| Introuvable | `errors/404.twig` | Résultat d’une recherche manquante | Signaler une ressource absente |
