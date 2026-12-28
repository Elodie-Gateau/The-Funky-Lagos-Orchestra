#!/bin/bash

# Migrations
php bin/console doctrine:migrations:migrate --no-interaction

# Cache
php bin/console cache:warmup --env=prod

# Démarrage PHP-FPM en arrière-plan
php-fpm -D

# Démarrage Nginx au premier plan.
# « exec » remplace le script par Nginx : il reçoit directement le signal d'arrêt de Docker
# et s'arrête aussitôt, au lieu que Docker attende 10 s avant de forcer l'arrêt.
exec nginx -g "daemon off;"
