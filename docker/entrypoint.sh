#!/bin/sh
set -e

if [ ! -f .env ]; then
    cp .env.example .env
fi

composer install --no-interaction --prefer-dist --no-progress

fill_secret() {
    if ! grep -q "^$1=." .env; then
        value=$(php -r 'echo bin2hex(random_bytes(16));')
        if grep -q "^$1=" .env; then
            sed -i "s|^$1=.*|$1=$value|" .env
        else
            printf '\n%s=%s\n' "$1" "$value" >> .env
        fi
    fi
}

if ! grep -q '^APP_KEY=.' .env; then
    php artisan key:generate --force
fi

fill_secret REVERB_APP_ID
fill_secret REVERB_APP_KEY
fill_secret REVERB_APP_SECRET

if ! grep -q '^JWT_SECRET=.' .env; then
    php artisan jwt:secret --force
fi

php artisan migrate --force
php artisan db:seed --force

exec "$@"
