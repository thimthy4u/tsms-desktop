
#!/bin/sh

set -e

cd /var/www/html

echo "========================================"
echo " Starting TSMS Application"
echo "========================================"

echo "[1/9] Preparing directories..."

mkdir -p \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

echo "[2/9] Clearing cached configuration..."

php artisan config:clear
php artisan route:clear
php artisan view:clear

rm -f public/hot

echo "[3/9] Running database migrations..."

php artisan migrate --force --no-interaction

echo "[4/9] Checking Cambodia location data..."

if [ "${DB_IMPORT_LOCATIONS:-false}" = "true" ]; then

    echo "Checking location source files..."

    for file in province.ts district.ts commune.ts village.ts; do
        if [ ! -f "database/data/$file" ]; then
            echo "ERROR: Missing database/data/$file"
            exit 1
        fi

        echo "Found: database/data/$file"
    done

    if [ "${DB_SEED:-false}" = "true" ]; then
        echo "Location import will run inside DatabaseSeeder."
    else
        echo "Importing Cambodia locations..."

        php artisan locations:import --no-interaction

        echo "Cambodia location import completed."
    fi

else
    echo "Standalone location import disabled."
fi

echo "[5/9] Checking database seeder..."

if [ "${DB_SEED:-false}" = "true" ]; then

    echo "Database seeding enabled."

    php artisan db:seed --force --no-interaction

    echo "Database seeding completed successfully."

else
    echo "Database seeding skipped."
fi

echo "[6/9] Preparing public storage..."

php artisan storage:link --force

echo "[7/9] Checking production assets..."

if [ ! -f public/build/manifest.json ]; then
    echo "ERROR: Vite manifest is missing!"
    exit 1
fi

echo "Vite manifest found."

echo "[8/9] Fixing permissions..."

chown -R www-data:www-data storage bootstrap/cache

chmod -R ug+rwX storage bootstrap/cache

echo "[9/9] Validating application..."

php -l public/index.php
php -l routes/web.php
php -l bootstrap/app.php

php artisan route:list --path=login

apache2ctl configtest

echo "========================================"
echo " TSMS is ready!"
echo "========================================"

exec apache2-foreground
