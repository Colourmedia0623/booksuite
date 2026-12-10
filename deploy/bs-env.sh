#!/bin/bash
# One-off server setup for BookSuite: database, .env, nginx, https, scheduler. Safe to re-run.
set -e
APP=/var/www/booksuite
cd $APP
SOCK=$(grep -rhoE 'unix:/run/php/php[0-9.]+-fpm.sock' /etc/nginx/sites-enabled/ | head -1)
echo "fpm: $SOCK"

# Database (password generated here and written only to .env).
if [ ! -f $APP/.env.ready ]; then
  PASS=$(openssl rand -hex 20)
  sudo mysql -e "CREATE DATABASE IF NOT EXISTS booksuite CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE USER IF NOT EXISTS 'booksuite'@'localhost' IDENTIFIED BY '$PASS'; ALTER USER 'booksuite'@'localhost' IDENTIFIED BY '$PASS'; GRANT ALL ON booksuite.* TO 'booksuite'@'localhost'; FLUSH PRIVILEGES;"
  cp /tmp/bsapp/.env.example.booksuite .env
  sed -i "s/^DB_PASSWORD=.*/DB_PASSWORD=$PASS/" .env
  php artisan key:generate --force >/dev/null
  touch .env.ready
  unset PASS
  echo "db+env ready"
fi

# nginx: both domains serve the app; the app decides which pages go where.
sudo tee /etc/nginx/sites-available/booksuite >/dev/null <<NGINX
server {
    listen 80;
    listen [::]:80;
    server_name booksuite.net www.booksuite.net booksuite.co.uk www.booksuite.co.uk;
    root $APP/public;
    index index.php;
    client_max_body_size 10m;
    add_header X-Content-Type-Options nosniff;
    location / { try_files \$uri \$uri/ /index.php?\$query_string; }
    location ~ \.php\$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass $SOCK;
        fastcgi_param SCRIPT_FILENAME \$realpath_root\$fastcgi_script_name;
    }
    location ~ /\.(?!well-known) { deny all; }
    location ~* \.(css|js|svg|png|jpg|webp|woff2?)\$ { expires 7d; access_log off; }
}
NGINX
sudo ln -sf /etc/nginx/sites-available/booksuite /etc/nginx/sites-enabled/booksuite
sudo nginx -t && sudo systemctl reload nginx

# Scheduler (reminders etc.).
echo "* * * * * www-data cd $APP && php artisan schedule:run >> /dev/null 2>&1" | sudo tee /etc/cron.d/booksuite >/dev/null

sudo chown -R ubuntu:www-data $APP
sudo chmod -R ug+rwX $APP/storage $APP/bootstrap/cache
echo ENV-DONE
