# ---------- Étape 1 : compilation du front (Vue + Vite) ----------
# Node ne sert qu'ici : il n'est pas présent dans l'image finale.
FROM node:22-slim AS assets

WORKDIR /app

# Les dépendances d'abord : Docker garde cette étape en cache tant que package*.json ne change pas.
COPY package.json package-lock.json ./
RUN npm ci --legacy-peer-deps

# Puis le code du front, et la compilation (résultat dans public/build).
COPY vite.config.js ./
COPY assets ./assets
RUN npm run build


# ---------- Étape 2 : image finale PHP + Nginx ----------
FROM php:8.4-fpm

# Installation des dépendances système (ffmpeg sert au traitement audio)
RUN apt-get update && apt-get install -y \
    git curl zip unzip nginx ffmpeg \
    libpng-dev libonig-dev libxml2-dev libzip-dev \
    && docker-php-ext-install pdo pdo_mysql mbstring zip opcache bcmath \
    && rm -rf /var/lib/apt/lists/*

# Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Dossier de travail
WORKDIR /var/www/html

# Dépendances PHP d'abord : en cache tant que composer.json et composer.lock ne changent pas.
# --no-scripts : les scripts Symfony ont besoin du code, ils sont lancés plus bas.
COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

# Copie du code (les fichiers exclus sont listés dans .dockerignore)
COPY . .

# Front compilé à l'étape 1
COPY --from=assets /app/public/build ./public/build

# Autoload optimisé, puis scripts Symfony (cache:clear, assets:install, importmap:install)
RUN APP_ENV=prod composer dump-autoload --no-dev --optimize \
    && APP_ENV=prod composer run-script --no-dev post-install-cmd

# Config Nginx
COPY docker/nginx.conf /etc/nginx/sites-available/default
COPY docker/php.ini /usr/local/etc/php/conf.d/custom.ini

# Permissions
RUN chown -R www-data:www-data /var/www/html/var

# Script de démarrage
COPY docker/start.sh /start.sh
RUN chmod +x /start.sh

EXPOSE 80

CMD ["/start.sh"]
