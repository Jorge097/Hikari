# Deploy a producción (Neubox, antes del bazar del 2-dic)

Fecha: 2026-11-28. **Estado: plan, nada ejecutado en Neubox.** Actualiza `docs/fase-6-deploy.md` (estructura de carpetas, cron, correo, rollback); lo que no se repite aquí sigue vigente allá.

Cada 🔒 necesita el "sí" de Jorge en el momento. Neubox no tiene SSH ni Terminal: los archivos van por FTP o el Administrador de archivos, y artisan corre desde un cron de una sola vez (`scripts/neubox-deploy.sh`).

## 0. Qué cambia respecto a producción

- Producción está en el commit `27b0a1a` (marzo), con **0 pedidos**. Hoy `main` lleva 17 migraciones nuevas.
- Se agregan dos cargas de datos: los 3 locales (`BranchSeeder`) y la colección navideña (`NutcrackerCollectionSeeder`, 21 productos con fotos). Las dos se pueden correr de nuevo sin duplicar.
- `.env` nuevo: Stripe, correo, tarifas de envío, aviso de privacidad y admins (sección 3).

## 1. Lo que falta para empezar

| Qué | Quién | Bloquea |
|---|---|---|
| ✅ Stripe (30-nov): cuenta activada, llave `rk_live_` y webhook `Tienda_webhook` (7 eventos) ya en el `.env`. Falta que Charlotte active SPEI y MSI en Métodos de pago | Charlotte | — |
| ✅ Domicilio en Torreón, Gómez y Lerdo: $50 fijo (30-nov). Nacional: se cotiza por WhatsApp (envia.com) | Charlotte | — |
| Cuenta `hikari@hikaricandlesandco.com` en cPanel y su contraseña SMTP | Jorge | Correos de pedido y reporte |

Decisión del 29-nov: `hikari@hikaricandlesandco.com` es el único correo (panel de Charlotte, contacto, facturas y reporte). Las facturas se hacen a mano en el portal del SAT: Facturama no se configura y el preflight lo marca solo como aviso. Cuando un cliente pide factura llega un aviso a `hikari@`; ya emitida, en el panel (Facturas → Marcar como emitida) se captura su UUID.

## 2. Ensayo local 🔒

1. Jorge descarga un respaldo fresco de producción (cPanel → Backup) a `C:\HikariProd`, fuera del repo.
2. Se importa en una base local nueva (`hikari_prodcopy2`) y se corre ahí lo mismo que hará el script: `migrate`, los dos seeders, `optimize`.
3. Se revisan catálogo, checkout, panel, Venta rápida y el código QR con esa base.
4. ✅ 29-nov: migraciones, seeders, catálogo, checkout, panel y cambio de cuentas probados en `hikari_prodcopy2` (respaldo del 24-nov).

Ya se ensayaron antes 11 de las 17 migraciones. Este ensayo cubre las 17 juntas; así se encontró y corrigió el orden de `add_delivery_to_orders` (commit `c4935cb`).

## 3. `.env` de producción (se arma en local, no se versiona)

Parte del `.env` actual del servidor: **se conserva `APP_KEY`**. Ver la plantilla completa en `fase-6-deploy.md` §6. Además:

```
APP_URL=https://hikaricandlesandco.com        # sin espacio al inicio
LOG_LEVEL=warning
QUEUE_CONNECTION=database
HIKARI_QUEUE_VIA_SCHEDULER=true

MAIL_USERNAME=hikari@hikaricandlesandco.com
MAIL_FROM_ADDRESS=hikari@hikaricandlesandco.com

ADMIN_EMAILS=<Jorge>,hikari@hikaricandlesandco.com
HIKARI_REPORT_EMAILS=hikari@hikaricandlesandco.com
HIKARI_BILLING_EMAIL=hikari@hikaricandlesandco.com

HIKARI_PRIVACY_RESPONSIBLE="Charlotte Alexzandra Franco Herrera"
HIKARI_PRIVACY_ADDRESS="Torreón, Coahuila, México"
HIKARI_PRIVACY_EMAIL=hikari@hikaricandlesandco.com
HIKARI_WHATSAPP_SALES=<WhatsApp de ventas>

HIKARI_SHIPPING_LOCAL_CENTS=5000          # $50 fijo; la idea es que recojan en el local
HIKARI_SHIPPING_NATIONAL_CENTS=0          # se cotiza por WhatsApp
HIKARI_FREE_SHIPPING_FROM_CENTS=250000

STRIPE_SECRET=sk_live_…
STRIPE_WEBHOOK_SECRET=whsec_…
```

## 4. Paquete (local)

```powershell
powershell -ExecutionPolicy Bypass -File scripts\build-release.ps1
```

Genera `dist\hikari-<commit>.zip` (carpetas `Hikari\` y `public_html\`), sin `storage/` ni `.env`. Se sube junto con `scripts/neubox-deploy.sh`.

## 5. Ventana de deploy (de noche) 🔒

1. 🔒 **Respaldo**: base (phpMyAdmin → Exportar), zip de `~/Hikari` sin `vendor` (lleva `storage/` y `.env`) y zip de `~/public_html`. Descargarlos fuera del servidor.
2. **Mantenimiento**: cron de una vez `cd ~/Hikari && php artisan down --refresh=15 >> ~/down.log 2>&1`. Esperar un minuto, revisar el log y borrar el cron. El aviso queda en `storage/framework/down`, que viaja con `storage`.
3. Renombrar `~/Hikari` → `~/Hikari_old` y `~/public_html` → `~/public_html_old` (no borrar).
4. Extraer el zip en `~/`. Mover `~/Hikari_old/storage` → `~/Hikari/storage` y poner el `.env` nuevo en `~/Hikari/.env`. **No tocar el enlace `public_html/storage`**: copiarlo desde `public_html_old` (el servidor no permite crear enlaces). 🔒 Quitar `Enlace.php`, `error_log` y `build.zip`.
5. Subir `neubox-deploy.sh` a `~/`, borrar `~/deploy.lock` si existe y crear el cron `* * * * * bash ~/neubox-deploy.sh`.
6. Al minuto revisar `~/deploy-*.log`: debe terminar en `== OK ==` y el preflight sin ✗ (las ! de Facturama pueden esperar). **Borrar el cron.**
   - El script busca solo el PHP de línea de comandos (`php` del cron es `php-cgi`); el log dice cuál usó. Los seeders solo corren con `SEED=1 bash ~/neubox-deploy.sh`.
   - En Extract y Move de cPanel la ruta ya parte de `~`: escribir `/`, no `/home/hikaric1`.
7. 🔒 **Cuentas** (phpMyAdmin → `users`). Ya no hay registro público. Revisar primero que los ids sigan siendo: 2 = Jorge, 3 = cuenta de prueba, 4 = Charlotte (respaldo del 24-nov). Luego:
   ```sql
   UPDATE users SET role = 'admin' WHERE id IN (2, 4);
   DELETE FROM users WHERE id = 3;
   ```
   30-nov: Charlotte conserva su correo de Gmail y su contraseña para entrar al panel; los avisos siguen llegando a `hikari@` por el `.env`. Ya no hay página pública de restablecer contraseña.
8. Cron permanente de `fase-6-deploy.md` §7 (`schedule:run` cada minuto).
9. ✅ El webhook live `https://hikaricandlesandco.com/stripe/webhook` y su `whsec_…` ya existen (30-nov). Después de subir, en Stripe → Webhooks → Tienda_webhook confirmar que los eventos de prueba lleguen con 200.
10. Pruebas en vivo:
   - compra real pequeña con tarjeta → pedido pagado en el panel, correo recibido → reembolso desde Stripe → pedido «Reembolsado»;
   - pedido "recoger en local", uno a domicilio y uno con C.P. fuera de La Laguna (queda Pendiente y llega aviso a `hikari@`);
   - Charlotte entra al panel; Venta rápida abre y cierra un evento de prueba (se anula la venta);
   - código QR con el dominio real, probado con la cámara antes de imprimir.

## 5b. Actualización sin mantenimiento

Para cambios chicos con producción ya arriba (desde el 1-dic). El sitio sigue abierto; entre extraer y que corra el script puede haber un minuto con errores en páginas nuevas.

1. 🔒 Respaldo de la base (phpMyAdmin → Exportar) y comprimir `~/Hikari` sin `vendor` como `Hikari-antes-<fecha>.zip`.
2. Subir `hikari-<commit>.zip` y `neubox-deploy.sh` a `~/`. Borrar `~/deploy.lock` si existe.
3. Extraer el zip en `/` **encima** de lo que hay: sobrescribe código, `build` y `vendor`; no trae `.env` ni `storage`, así que esos no se tocan.
4. Enseguida, crear el cron `* * * * * bash ~/neubox-deploy.sh` (migra, cachea y corrige permisos). Al minuto revisar `~/deploy-*.log` hasta `== OK ==` y **borrar el cron**.
5. Borrar el zip y `deploy.lock`.

Rollback: extraer el zip de respaldo encima y, si la migración ya corrió, restaurar la base del paso 1.

## 6. Rollback

Igual que `fase-6-deploy.md` (Rollback): mantenimiento, regresar `storage` a `Hikari_old`, renombrar carpetas y 🔒 restaurar el respaldo de la base del paso 5.1 (el código viejo no entiende las tablas nuevas).

## 7. Después

- Una semana sin problemas → 🔒 borrar `Hikari_old` y `public_html_old`.
- Revisar `storage/logs/laravel.log` los primeros días.
- SPF, DKIM y DMARC del correo (`fase-6-deploy.md` §8).
