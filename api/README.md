# RCBA API PHP

API REST PHP sans Composer.

## Installation

Copier le contenu de ce dossier dans `/public/api/`.

Structure :

/public/api/
- .htaccess
- index.php
- lib/request.php
- lib/response.php
- public/data.php
- public/teams.php
- public/players.php

## Routage

Le `.htaccess` envoie toutes les routes vers `index.php`.

Le routeur déduit automatiquement :

`/api/{scope}/{resource}/...`

Exemples :

`GET /api/public/teams/13`
-> `/api/public/teams.php`

`GET /api/public/teams/12/players/12345678`
-> `/api/public/players.php`

Le routeur transmet les paramètres à `handle($method, $params, $route)`.

## Ajouter une ressource

Créer simplement `/api/public/staff.php`.

Sans modifier `index.php`, les routes deviennent :

GET    /api/public/staff
GET    /api/public/staff/12
POST   /api/public/staff
PUT    /api/public/staff/12
DELETE /api/public/staff/12

Pour une autre zone, créer `/api/club/staff.php` :

/api/club/staff
/api/club/staff/12

## Authentification JWT

Les routes `/api/club/...` exigent un en-tête `Authorization: Bearer <token>`.
Le token est émis par `POST /authentication/login` et expire après une heure.
Le serveur PHP doit avoir la variable d'environnement `CLUB_MANAGER_JWT_SECRET`
configurée avec une valeur aléatoire d'au moins 32 caractères. Utiliser la même
valeur pour l'authentification et l'API.

## Important

Les routes `/api/club/...` sont protégées par JWT. Les routes suivantes écrivent
en base de données avec des requêtes préparées :

- `POST /api/club/players` crée un joueur avec `first_name`, `last_name` et
  `position` (facultatifs : `licence`, `birth_date`).
- `POST /api/club/players/{playerId}/categories/{categoryId}` affecte un joueur
  à une catégorie.
- `POST /api/club/players/{playerId}/teams/{teamId}` affecte un joueur à une
  équipe.

Exécuter les scripts SQL numérotés du dossier `../database/` dans l’ordre. Le
transfert des anciennes affectations d’équipe est effectué avant la suppression
de `players.team_id`.
