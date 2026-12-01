#!/bin/bash
# Pasos de artisan del deploy en Neubox (sin SSH): lo corre un cron UNA sola vez.
# Subir a ~/neubox-deploy.sh. Cron: * * * * * bash ~/neubox-deploy.sh
# Deja el log en ~/deploy-<fecha>.log. Borrar el cron al terminar.
set -euo pipefail

[ -f ~/deploy.lock ] && exit 0
touch ~/deploy.lock
exec >>~/deploy-"$(date +%Y%m%d-%H%M)".log 2>&1

PHP=${PHP:-php}

# El zip hecho en Windows se extrae con 0777/0666: carpetas 755, archivos 644
chmod -R u=rwX,go=rX ~/Hikari ~/public_html
chmod 640 ~/Hikari/.env

cd ~/Hikari

echo "== $(date) =="
$PHP -v
$PHP -r 'exit(PHP_VERSION_ID >= 80200 ? 0 : 1);' || { echo 'PHP menor a 8.2'; exit 1; }

# Si algo falla aquí el sitio sigue en mantenimiento (se hace rollback)
$PHP artisan migrate --force
# Cargas iniciales solo con SEED=1: BranchSeeder pisaría lo editado en el panel
if [ "${SEED:-0}" = "1" ]; then
    $PHP artisan db:seed --class=BranchSeeder --force
    $PHP artisan db:seed --class=NutcrackerCollectionSeeder --force
fi
$PHP artisan optimize
$PHP artisan filament:optimize
$PHP artisan hikari:preflight || true

$PHP artisan up
echo "== OK $(date) =="
