#!/bin/bash
# Deploy app code from /tmp/bsapp over the Laravel install, then migrate and cache.
set -e
APP=/var/www/booksuite
cd $APP
rsync -a --exclude .git --exclude .env.example.booksuite /tmp/bsapp/ $APP/
# The skeleton's own users/cache/jobs migrations stay; remove the default welcome route file only if ours is present.
php artisan migrate --force
php artisan config:cache >/dev/null
php artisan route:cache >/dev/null
php artisan view:cache >/dev/null
sudo chown -R ubuntu:www-data $APP
sudo chmod -R ug+rwX $APP/storage $APP/bootstrap/cache
sudo systemctl reload php8.5-fpm
echo DEPLOY-DONE
