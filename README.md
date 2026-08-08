# 🎷 The Funky Lagos Orchestra

Site web officiel de **The Funky Lagos Orchestra** : présentation du groupe, des musiciens, des albums et morceaux (avec système de likes), des événements/concerts et de la galerie photo.

<p>
  <img src="https://img.shields.io/badge/PHP-8.4-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.4" />
  <img src="https://img.shields.io/badge/Symfony-8.0-000000?style=for-the-badge&logo=symfony&logoColor=white" alt="Symfony 8" />
  <img src="https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL 8" />
</p>
<p>
  <img src="https://img.shields.io/badge/Vue.js-3.5-4FC08D?style=for-the-badge&logo=vue.js&logoColor=white" alt="Vue.js 3" />
  <img src="https://img.shields.io/badge/Sass-CC6699?style=for-the-badge&logo=sass&logoColor=white" alt="Sass" />
</p>
<p>
  <img src="https://img.shields.io/badge/Docker-Compose-2496ED?style=for-the-badge&logo=docker&logoColor=white" alt="Docker" />
  <img src="https://img.shields.io/badge/GitHub_Actions-CI/CD-2088FF?style=for-the-badge&logo=githubactions&logoColor=white" alt="GitHub Actions" />
</p>

## Sommaire

- [Stack technique](#stack-technique)
- [Prérequis](#prérequis)
- [Installation](#installation)
- [Base de données](#base-de-données-avec-docker)
- [Développement](#développement)
- [Tests](#tests)
- [Structure du projet](#structure-du-projet)
- [Déploiement](#déploiement)

## Stack technique

**Back-end**
- [Symfony 8](https://symfony.com/) (PHP 8.4)
- [Doctrine ORM](https://www.doctrine-project.org/) + Doctrine Migrations
- MySQL 8.0
- [Symfony AssetMapper](https://symfony.com/doc/current/frontend/asset_mapper.html) / [pentatrion/vite-bundle](https://github.com/lhapaipai/vite-bundle) pour l'intégration Vite
- Google Analytics Data API pour les statistiques

**Front-end**
- [Vue 3](https://vuejs.org/) + [Vite](https://vitejs.dev/)
- [Pinia](https://pinia.vuejs.org/) (gestion d'état)
- [Vue Router](https://router.vuejs.org/)
- [Vue I18n](https://vue-i18n.intlify.dev/) (fr / en)
- [Chart.js](https://www.chartjs.org/), [Swiper](https://swiperjs.com/), [Iconify](https://iconify.design/), [Lucide](https://lucide.dev/)
- Sass

**Infrastructure**
- Docker / Docker Compose (MySQL + Mailpit en dev, app + MySQL en prod)
- Nginx (production)
- Déploiement continu via GitHub Actions (SSH)

## Prérequis

- PHP >= 8.4 avec les extensions `ctype`, `fileinfo`, `iconv`
- [Composer](https://getcomposer.org/)
- Node.js (LTS) et npm
- Docker et Docker Compose
- [Symfony CLI](https://symfony.com/download) (optionnel, recommandé pour le serveur de dev)

## Installation

```bash
# Cloner le dépôt
git clone https://github.com/Elodie-Gateau/The-Funky-Lagos-Orchestra.git
cd The-Funky-Lagos-Orchestra

# Installer les dépendances PHP
composer install

# Installer les dépendances front-end
npm install

# Copier et configurer les variables d'environnement
cp .env .env.local
# → renseigner DATABASE_URL, MAILER_DSN, GOOGLE_ANALYTICS_*, etc.
```

## Base de données (avec Docker)

```bash
# Démarrer MySQL (+ Mailpit pour les emails en dev)
docker compose up -d

# Appliquer les migrations
php bin/console doctrine:migrations:migrate
```

## Développement

```bash
# Serveur Symfony
symfony server:start
# ou
php -S 127.0.0.1:8000 -t public

# Build des assets front-end (Vite) en mode watch
npm run dev
```

L'application est ensuite accessible sur `http://localhost:8000`.


## Structure du projet

```
├── assets/            # Front-end Vue (composants, vues, stores Pinia, i18n, styles)
├── config/            # Configuration Symfony
├── docker/            # Configuration Nginx, PHP, script de démarrage
├── migrations/        # Migrations Doctrine
├── public/            # Point d'entrée web, médias (audio, images, uploads)
├── src/
│   ├── Controller/    # Contrôleurs (front + API)
│   ├── Entity/        # Entités Doctrine (Album, Event, Like, Musician, Photo, Setting, Track, User)
│   ├── Repository/    # Repositories Doctrine
│   ├── Security/      # Authentification / autorisations
│   └── Service/       # Logique métier
├── templates/         # Templates Twig
├── translations/      # Traductions Symfony (fr/en)
└── tests/             # Tests PHPUnit
```

## Déploiement

Le déploiement en production est automatisé via **GitHub Actions** ([`.github/workflows/deploy.yml`](.github/workflows/deploy.yml)) : chaque push sur `main` déclenche une connexion SSH au serveur, un `git pull`, puis un rebuild et redémarrage des conteneurs Docker (`compose.prod.yaml`) suivis d'un `cache:clear` en environnement de production.
