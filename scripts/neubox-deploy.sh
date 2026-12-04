#!/bin/bash
# Pasos de artisan del deploy en Neubox (sin SSH): lo corre un cron UNA sola vez.
# Subir a ~/neubox-deploy.sh. Cron: * * * * * bash ~/neubox-deploy.sh
# Deja el log en ~/deploy-<fecha>.log. Borrar el cron al terminar.
set -euo pipefail

[ -f ~/deploy.lock ] && exit 0
touch ~/deploy.lock
exec >>~/deploy-"$(date +%Y%m%d-%H%M)".log 2>&1

# El "php" del cron puede ser php-cgi (ignora los argumentos): busca uno de línea de comandos >= 8.2
PHP=""
for bin in ${PHP_BIN:-} /opt/cpanel/ea-php82/root/usr/bin/php /opt/cpanel/ea-php83/root/usr/bin/php \
           /opt/alt/php82/usr/bin/php /opt/alt/php83/usr/bin/php /usr/local/bin/php /usr/bin/php; do
    [ -x "$bin" ] || continue
    if [ "$("$bin" -r 'echo PHP_SAPI === "cli" && PHP_VERSION_ID >= 80200 ? "ok" : "no";' 2>/dev/null)" = "ok" ]; then
        PHP=$bin
        break
    fi
done
echo "== $(date) =="
if [ -z "$PHP" ]; then
    echo 'No hay PHP de línea de comandos >= 8.2. Disponibles:'
    ls -d /opt/cpanel/ea-php*/root/usr/bin/php /opt/alt/php*/usr/bin/php 2>/dev/null || true
    exit 1
fi
echo "PHP: $PHP"
$PHP -v

# El zip hecho en Windows se extrae con 0777/0666: carpetas 755, archivos 644
chmod -R u=rwX,go=rX ~/Hikari ~/public_html
chmod 640 ~/Hikari/.env

cd ~/Hikari

# Si algo falla, el log lo dice y se hace rollback. up no hace nada si no hubo mantenimiento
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
