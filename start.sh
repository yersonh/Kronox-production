#!/bin/bash
php artisan migrate --force

# Datos iniciales (catálogos y cuentas). Solo para instalaciones nuevas o de
# demostración. Necesita que Core responda; si falla, la aplicación arranca igual.
if [ "$SEED_ON_DEPLOY" = "true" ]; then
    php artisan db:seed --force || echo "AVISO: no se pudieron cargar los datos iniciales." >&2
fi

php artisan schedule:work &
php artisan queue:work --tries=1 --timeout=0 &
php artisan serve --host=0.0.0.0 --port=${PORT:-8000}
