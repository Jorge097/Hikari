# Auditoría de seguridad (29-nov-2026)

Commit revisado: `007db85`. Alcance: código de la app, dependencias, historial de git, `.env` de producción en borrador y el sitio publicado hoy (solo lectura).

No cubre: Semgrep (no está instalado en esta máquina), pruebas de intrusión activas, configuración interna del servidor de Neubox ni del panel de Stripe.

## Hallazgos

| # | Severidad | Hallazgo | Estado |
|---|---|---|---|
| 1 | **Alta** | El webhook de Stripe acepta firmas si `STRIPE_WEBHOOK_SECRET` está vacío | ✅ Corregido |
| 2 | Media | 7 avisos de seguridad en 5 dependencias PHP | ✅ Corregido |
| 3 | Media | Archivos sueltos públicos en producción (`build.zip`, `Enlace.php`) | Se quitan en el deploy (paso 5.4) |
| 4 | Baja | El checkout sobrescribe nombre y teléfono de un cliente existente | ✅ Corregido |
| 5 | Baja | Acceso de admin por `ADMIN_EMAILS` + cambio de correo en `/profile` | Abierto |
| 6 | Baja | Se aceptan imágenes SVG al subir fotos de producto | ✅ Corregido |
| 7 | Baja | Sin `Content-Security-Policy` | Recomendación |
| 8 | Info | El servidor anuncia la versión de PHP (`X-Powered-By: PHP/8.2.36`) | Recomendación |

### 1. Webhook con secreto vacío (Alta)

`StripeWebhookController` verifica la firma con `config('services.stripe.webhook_secret')`. Si está vacío, la firma es un HMAC con llave vacía y cualquiera puede calcularla.

**Cómo se explota:** alguien hace un pedido, copia el id `cs_…` de la URL de Stripe y envía un `checkout.session.completed` falso con `payment_status: paid`. El pedido queda **pagado sin pagar**.

**Cuándo aplica:** en el plan de deploy el sitio se abre en el paso 5.6 y el `whsec_…` llega hasta el 5.9. En esa ventana, con `STRIPE_SECRET` ya puesto, el checkout funciona y el webhook es falsificable.

**Arreglo:** rechazar el webhook si el secreto está vacío y habilitar los pagos en línea solo cuando existan las dos llaves. Con prueba.

### 2. Dependencias (Media)

`composer audit --no-dev`: `symfony/routing` (2), `symfony/mailer` (2), `symfony/http-kernel`, `symfony/html-sanitizer`, `league/csv`. Todas tienen parche dentro de las versiones actuales (7.4.x, 9.29.1); `composer update` de esos paquetes cambia 12 paquetes en el lock, sin cambios de versión mayor. npm: 0 vulnerabilidades.

Los de `symfony/mailer` son ataques de intermediario sobre STARTTLS; producción usa SMTPS en el puerto 465, así que el riesgo real es bajo, pero se actualiza igual.

### 3. Archivos sueltos en `public_html` de producción (Media, ya en el plan)

Hoy, en el sitio publicado:

- `https://hikaricandlesandco.com/build.zip` se descarga (158 KB de assets compilados viejos).
- `Enlace.php` se ejecuta (responde 500 porque el servidor bloquea `symlink()`).
- `error_log`, `.env` y `storage/logs/laravel.log` **no** son accesibles (404).

El paso 5.4 del deploy ya los borra. Si se quiere cerrar antes, se pueden borrar hoy desde el Administrador de archivos (🔒).

### 4. El checkout sobrescribe datos del cliente (Baja)

`CheckoutService::createOrder` busca al cliente por correo y le pone el nombre y teléfono del formulario. Cualquiera que conozca el correo de un cliente puede cambiar cómo aparece en el panel. Los pedidos guardan su propia copia de nombre y teléfono, así que el daño se limita a la ficha del cliente.

**Arreglo:** solo llenar nombre y teléfono si el cliente es nuevo o los tiene vacíos.

### 5. `ADMIN_EMAILS` y `/profile` (Baja)

Quien tenga un correo listado en `ADMIN_EMAILS` es admin aunque su rol no lo sea, y la página `/profile` (heredada de Breeze) deja cambiar el correo sin confirmarlo. Hoy no es explotable: ya no hay registro público, los dos correos de `ADMIN_EMAILS` ya tienen cuenta (la regla `unique` impide tomarlos) y el SQL del paso 5.7 les pone rol `admin`.

**Arreglo opcional:** después del deploy dejar `ADMIN_EMAILS` solo como respaldo o vaciarlo, y quitar `/profile` y `/dashboard` si no se usan.

### 6. SVG en fotos de producto (Baja)

`FileUpload::make('image')->image()` acepta `image/*`, que incluye SVG. Un SVG puede llevar JavaScript y se sirve desde el mismo dominio. Solo los admins suben fotos.

**Arreglo:** limitar a `image/jpeg`, `image/png` y `image/webp`.

### 7. Sin Content-Security-Policy (Baja)

`SecurityHeaders` ya pone `X-Frame-Options`, `nosniff`, `Referrer-Policy`, `Permissions-Policy` y HSTS. Falta CSP. Recomendación: agregarla primero en modo `Report-Only` para no romper Vite, Inertia ni Filament.

### 8. Versión de PHP visible (Info)

La cabecera viene del servidor, no de Laravel. Se apaga con `expose_php = Off` en cPanel → Selector de PHP → Opciones.

## Lo que está bien

- **Panel:** todas las políticas niegan por defecto y solo el admin escribe; el contador solo consulta ventas. Venta rápida y Código QR exigen admin.
- **Registro público cerrado** (commit `007db85`).
- **Precios:** el pedido se arma con precios del catálogo, nunca con los del navegador; se validan aroma, tamaño y color contra el producto.
- **Webhook:** idempotente (`stripe_events`), solo marca pagado con `payment_status = paid` y guarda el monto que reporta Stripe.
- **Página de pedido confirmado:** se busca por el id de sesión de Stripe (no adivinable) y muestra solo folio, estado y total.
- **Factura:** pide folio **y** correo, con el mismo mensaje si no coinciden, y tiene límite de 5 por minuto. Los XML/PDF y reportes se guardan en el disco privado.
- **Límites:** checkout 10/min por IP, login con límite de intentos.
- **Sin** `dangerouslySetInnerHTML`, `{!! !!}`, `eval`/`exec` ni SQL armado con datos del usuario (los `whereRaw` usan valores fijos o parámetros).
- **Secretos:** `.env` ignorado; el historial de git solo tiene contraseñas de ejemplo; el `.env` de producción vive fuera del repo con `APP_DEBUG=false`, `LOG_LEVEL=warning` y cookies seguras.
- **`.htaccess`:** fuerza HTTPS y bloquea archivos ocultos (`.env` da 404 en producción).
