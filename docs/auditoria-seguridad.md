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

---

# Auditoría completa previa al deploy (30-nov-2026)

Commit revisado: `88bd833` → corregido hasta `d859108`. Alcance: preflight con el `.env` de producción (base `hikari_prodcopy2`), login real al SMTP sin enviar correo, cuenta y webhook de Stripe (solo lectura), dependencias, revisión de código y ataques en vivo contra el servidor local. No incluye ataques contra producción ni Neubox.

## Estado funcional

| Revisión | Resultado |
|---|---|
| Pruebas | ✅ 195 pasan (978 aserciones) |
| Build de Vite | ✅ |
| Preflight con `.env` de producción | ✅ todo en verde. Las 2 fallas son solo de esta máquina (Vite corriendo y OneDrive en solo lectura); el script de paquete quita `public/hot`. Facturama: aviso esperado (facturas a mano) |
| SMTP `hikari@` (puerto 465) | ✅ autentica |
| Stripe | ✅ cobros y depósitos activos, MX/MXN, tarjeta y OXXO activos. SPEI y MSI los activa Charlotte |
| Webhook | ✅ `https://hikaricandlesandco.com/stripe/webhook`, live, 7 eventos |
| Migraciones | ✅ ninguna pendiente en la copia de producción |

## Ataques probados

| Ataque | Resultado |
|---|---|
| Archivos sensibles (`.env`, `.git`, `composer.*`, logs, `vendor`, `artisan`, sqlite, traversal con `..%2f`) | ✅ 404/403 |
| Herramientas de depuración (`_ignition`, `telescope`, `horizon`, `_debugbar`) | ✅ no existen |
| `/register` y reset de contraseña del panel | ✅ 404 |
| CSRF en `POST /checkout` | ✅ 419 |
| Inyección SQL en `/producto`, `/velas`, `/factura` | ✅ sin errores SQL |
| XSS reflejado en `/factura?folio=<script>` | ✅ escapado |
| Firma de `/pedido/recibido` (sin firma o inventada) | ✅ 403 |
| `session_id` adivinado en `/pedido/confirmado` | ✅ 404 |
| Webhook sin firma o con firma falsa | ✅ rechazado |
| Fuerza bruta en `/login` | ✅ bloqueo tras 5 intentos |
| Límites: checkout 10/min, factura 5/min | ✅ 429 |
| Manipulación de precios, cantidades y campos extra | ✅ cubierto por pruebas: el servidor usa precios del catálogo y campos explícitos |

## Hallazgos nuevos

| # | Severidad | Hallazgo | Estado |
|---|---|---|---|
| 9 | **Alta** | Filament 5.11.2 con 18 avisos publicados el 28-nov (saltar la autorización de acciones, XSS en RichEditor, revelar correos en el login, etc.) | ✅ Filament 5.12.3 (`c5548a9`) |
| 10 | Media | Inyección de Markdown en correos: un nombre como `[Verifica tu cuenta](https://…)` llegaba como enlace real al correo de Charlotte (phishing con su propia marca) | ✅ `@md()` escapa datos del cliente (`d859108`) |
| 11 | Media | Spam de pedidos: el envío nacional crea el pedido y manda correo sin pago; con 10/min por IP eran hasta 14,400 al día | ✅ además 50 por día por IP (`d508d56`) |
| 12 | Media | `/forgot-password` (Breeze) sigue público: confirma qué correos son del panel y manda correos de restablecimiento a quien sea. También quedan `/login`, `/dashboard` y `/profile` de Breeze sin uso | Abierto: quitar (borra archivos, requiere aprobación) |
| 13 | Baja | `/pedido/confirmado?session_id[]=1` daba error 500 | ✅ 404 (`8aba2f1`) |
| 14 | Info | `X-Powered-By` seguía saliendo (lo pone PHP, no Laravel) | ✅ `header_remove` (`8aba2f1`) |

Siguen abiertos de la auditoría anterior: #5 (`ADMIN_EMAILS`, se resuelve con #12) y #7 (CSP).

## Recomendaciones después del deploy

- Activar la verificación en dos pasos (app autenticadora) en el panel para las cuentas admin.
- Si aparece spam a pesar de los límites, agregar Cloudflare Turnstile al checkout.
- Respaldo automático de la base en cPanel (semanal) además del manual antes de cada deploy.
- CSP en modo `Report-Only` y luego obligatoria.
