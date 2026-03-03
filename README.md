# EcoGarden API – Projet 12 OpenClassrooms

Ce dépôt contient une API REST construite avec Symfony 7 pour le projet n°12 de la formation **OpenClassrooms – Concepteur développeur d'application PHP / Symfony**.

L'API fournit :
- une gestion des utilisateurs et de l'authentification via **JWT** ;
- des **conseils de jardinage** en fonction du mois ;
- une **intégration à l'API OpenWeatherMap** pour récupérer la météo de la ville de l'utilisateur.

---

## 1. Contexte pédagogique

Ce projet s'inscrit dans le cadre du parcours OpenClassrooms "Concepteur développeur d'application PHP / Symfony" et constitue le **12ème projet** du cursus. 

Objectifs pédagogiques principaux :
- Concevoir et exposer une API RESTful sécurisée ;
- Gérer l'authentification basée sur des tokens JWT ;
- Intégrer une API externe (OpenWeatherMap) avec mise en cache ;
- Manipuler Doctrine ORM (entités, relations, migrations, fixtures) ;
- Appliquer les bonnes pratiques Symfony (services, contrôleurs fins, validation, sécurité).

---

## 2. Stack technique

- PHP `>= 8.2`
- Symfony `7.4.*`
- Doctrine ORM `^3.6`
- Doctrine Migrations & Fixtures
- LexikJWTAuthenticationBundle `^3.2`
- Symfony HttpClient (appel API météo)
- Cache Symfony (cache.app) pour la météo

---

## 3. Prérequis

- PHP 8.2+
- Composer 2+
- Un SGBD supporté par Doctrine (MySQL/MariaDB/PostgreSQL…)
- Extensions PHP : `ext-ctype`, `ext-iconv` (et celles nécessaires à votre SGBD)
- (Optionnel mais recommandé) : Symfony CLI pour lancer le serveur local

---

## 4. Installation du projet

1. **Cloner le dépôt**

```bash
git clone https://github.com/gregmelo/P12_API_Symfony.git
cd P12_API_Symfony
```

2. **Installer les dépendances PHP**

```bash
composer install
```

3. **Configurer les variables d'environnement**

Copiez le fichier `.env` en `.env.local` et adaptez au besoin :

```bash
cp .env .env.local
```

Dans `.env.local`, configurez au minimum :

```bash
DATABASE_URL="mysql://user:password@127.0.0.1:3306/ecogarden?serverVersion=8.0"
APP_SECRET=change_me_app_secret

# Clés JWT (chemins vers les fichiers générés)
JWT_SECRET_KEY=%kernel.project_dir%/config/jwt/private.pem
JWT_PUBLIC_KEY=%kernel.project_dir%/config/jwt/public.pem
JWT_PASSPHRASE=change_me_passphrase

# Clé API OpenWeatherMap
OPENWEATHER_API_KEY=your_openweather_api_key
```

> Adaptez évidemment `DATABASE_URL`, les chemins et les secrets à votre environnement.

4. **Générer les clés JWT (si besoin)**

Avec LexikJWTAuthenticationBundle, vous pouvez générer les clés privées/publiques :

```bash
php bin/console lexik:jwt:generate-keypair
```

Les variables `JWT_SECRET_KEY`, `JWT_PUBLIC_KEY` et `JWT_PASSPHRASE` doivent correspondre à ces clés et à la passphrase utilisée.

5. **Créer la base de données**

```bash
php bin/console doctrine:database:create
```

6. **Appliquer les migrations**

```bash
php bin/console doctrine:migrations:migrate
```

7. **Charger les fixtures (rôles, mois, conseils, utilisateurs de test, etc.)**

```bash
php bin/console doctrine:fixtures:load
```

8. **Lancer le serveur de développement**

Avec Symfony CLI :

```bash
symfony serve -d
```

Ou avec PHP natif :

```bash
php -S localhost:8000 -t public
```

L'API sera alors disponible sur : `http://localhost:8000`.

---

## 5. Authentification & sécurité

La sécurité est configurée dans `config/packages/security.yaml` et repose sur **JWT** via LexikJWTAuthenticationBundle.

### 5.1. Flux d'authentification

1. **Inscription (publique)** via `POST /user` ;
2. **Connexion** via `POST /auth` avec email et mot de passe ;
3. Récupération d'un **token JWT** ;
4. Utilisation du token dans l'en-tête `Authorization: Bearer <token>` pour accéder aux routes protégées.

### 5.2. Règles d'accès principales

Extrait logique des règles (simplifié) :

- Routes **publiques** :
  - `POST /auth` : connexion, récupération du JWT ;
  - `POST /user` : inscription d'un nouvel utilisateur.

- Routes accessibles aux **utilisateurs authentifiés** (`ROLE_USER` ou `ROLE_ADMIN`) :
  - `GET /conseil` et `GET /conseil/{mois}` : lecture des conseils ;
  - `GET /meteo` et `GET /meteo/{ville}` : lecture des données météo.

- Routes **administrateur** (`ROLE_ADMIN`) :
  - Création / modification / suppression de conseils ;
  - Mise à jour / suppression d'utilisateurs.

### 5.3. Politique de mot de passe

Lors de la création ou mise à jour d'un utilisateur, le mot de passe doit respecter les contraintes suivantes :

- au moins **10 caractères** ;
- au moins **1 lettre minuscule** ;
- au moins **1 lettre majuscule** ;
- au moins **1 chiffre** ;
- au moins **1 caractère spécial**.

En cas de non-respect, l'API renvoie un statut `400` avec un message explicite.

### 5.4. Exemple d'authentification

**Requête** :

```http
POST /auth HTTP/1.1
Host: localhost:8000
Content-Type: application/json

{
  "email": "user@example.com",
  "password": "MotDePasse#2025"
}
```

**Réponse (200)** :

```json
{
  "token": "<jwt_token>"
}
```

Ensuite, pour appeler une route protégée :

```http
GET /meteo HTTP/1.1
Host: localhost:8000
Authorization: Bearer <jwt_token>
```

---

## 6. Endpoints principaux

### 6.1. Racine de l'API

- `GET /`
  - Retourne un message simple (`"API EcoGarden & co"`) permettant de vérifier que l'API répond.

### 6.2. Authentification

- `POST /auth`
  - Corps JSON : `{ "email": string, "password": string }` ;
  - Vérifie les identifiants et retourne un token JWT en cas de succès.

### 6.3. Utilisateurs

Contrôleur : `App\Controller\UserController`.

- `POST /user`
  - **Accès** : public ;
  - Inscription d'un nouvel utilisateur ;
  - Corps JSON :
    - `email` (unique) ;
    - `password` (respectant la politique de complexité) ;
    - `city` (ville de l'utilisateur, utilisée pour la météo) ;
  - Retourne un `201 Created` avec les informations principales de l'utilisateur (id, email, city, rôle, dates de création/mise à jour).

- `PUT /user/{id}` ou `PATCH /user/{id}`
  - **Accès** : admin (`ROLE_ADMIN`) ;
  - Mise à jour partielle de l'utilisateur (email, password, city, roles).

- `GET /user/{id}`
  - **Accès** : réservé à l'API sécurisée (configuration selon `security.yaml`) ;
  - Retourne le détail d'un utilisateur (id, email, city, rôle, dates).

- `DELETE /user/{id}`
  - **Accès** : admin (`ROLE_ADMIN`) ;
  - Supprime un utilisateur (réponse `204 No Content` en cas de succès).

### 6.4. Conseils (jardinage)

Contrôleur : `App\Controller\ConseilController`.

- `GET /conseil`
  - **Accès** : utilisateur authentifié (`ROLE_USER` min.) ;
  - Retourne la liste des conseils pour le **mois courant** ;
  - Statut `204 No Content` si aucun conseil pour le mois courant.

- `GET /conseil/{mois}`
  - **Accès** : utilisateur authentifié ;
  - `{mois}` : entier entre `1` (janvier) et `12` (décembre) ;
  - Retourne la liste des conseils liés au mois demandé ;
  - `400` si le mois est hors intervalle, `204` si aucun conseil.

- `POST /conseil`
  - **Accès** : admin (`ROLE_ADMIN`) ;
  - Crée un nouveau conseil.
  - Corps JSON attendu :
    - `content` : texte du conseil ;
    - `months` : tableau de numéros de mois (`1–12`).

- `PUT /conseil/{id}` ou `PATCH /conseil/{id}`
  - **Accès** : admin (`ROLE_ADMIN`) ;
  - Mise à jour partielle du contenu et/ou des mois associés.

- `DELETE /conseil/{id}`
  - **Accès** : admin (`ROLE_ADMIN`) ;
  - Supprime un conseil (`204 No Content` si succès).

### 6.5. Météo

Contrôleur : `App\Controller\MeteoController`, service : `App\Service\MeteoService`.

- `GET /meteo/{ville}`
  - **Accès** : utilisateur authentifié (`ROLE_USER`) ;
  - Récupère la météo pour la ville passée en paramètre ;
  - Utilise l'API OpenWeatherMap (ville, température, ressenti, humidité, description, vitesse du vent) ;
  - `404` si la ville est introuvable par l'API météo.

- `GET /meteo`
  - **Accès** : utilisateur authentifié ;
  - Utilise la ville de l'utilisateur connecté (`User::getCity()`) pour interroger la météo ;
  - `400` si la ville n'est pas disponible sur le profil utilisateur ;
  - `404` si la ville n'est pas reconnue par l'API météo.

Le service `MeteoService` met en cache les réponses pendant **10 minutes** pour limiter les appels à l'API externe.

---

## 7. Modèle de données (vue d'ensemble)

Entités principales :

- `User` : utilisateur de l'application (email, mot de passe hashé, ville, dates, rôles) ;
- `Role` : rôle métier (ex. `ROLE_USER`, `ROLE_ADMIN`) lié aux utilisateurs ;
- `Mois` : représentation d'un mois de l'année (numéro, nom) ;
- `Conseil` : conseil de jardinage lié à un ou plusieurs `Mois`.

Les fixtures fournies initialisent notamment :
- les rôles de base (`ROLE_USER`, `ROLE_ADMIN`) ;
- les 12 mois de l'année ;
- un jeu d'exemples de conseils ;
- éventuellement des utilisateurs de démonstration.

---

## 8. Lancement en local & tests rapides

Une fois le serveur démarré :

1. Vérifier que l'API répond :
   - `GET http://localhost:8000/`
2. Créer un utilisateur :
   - `POST http://localhost:8000/user` avec un corps JSON valide ;
3. Se connecter :
   - `POST http://localhost:8000/auth` pour récupérer un token ;
4. Appeler une route protégée avec le token dans `Authorization: Bearer <token>` :
   - `GET http://localhost:8000/conseil` ;
   - `GET http://localhost:8000/meteo`.

---

## 9. Améliorations possibles

Quelques pistes d'améliorations futures :

- Ajout de tests automatisés (unitaires et fonctionnels) ;
- Documentation OpenAPI/Swagger de l'ensemble des endpoints ;
- Ajout de validation formelle (constraints Symfony Validator) sur les DTO/entités exposées ;
- Gestion plus fine des erreurs de l'API externe (OpenWeatherMap) ;
- Pagination et filtrage avancé sur les listes de conseils.

---

## 10. Auteur

- **Grégory Véricel** – Projet 12 du parcours OpenClassrooms *Concepteur développeur d'application PHP / Symfony*.
