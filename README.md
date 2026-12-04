<div align="center">

# Hikari Candles & Co.

**Tienda en línea de velas artesanales hechas a mano en Torreón, Coahuila.**

![Laravel](https://img.shields.io/badge/Laravel_12-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP_8.2+-777BB4?style=flat-square&logo=php&logoColor=white)
![React](https://img.shields.io/badge/React-20232A?style=flat-square&logo=react&logoColor=61DAFB)
![Inertia](https://img.shields.io/badge/Inertia.js-9553E9?style=flat-square&logo=inertia&logoColor=white)
![Filament](https://img.shields.io/badge/Filament_5-FDAE4B?style=flat-square&logoColor=black)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-38B2AC?style=flat-square&logo=tailwind-css&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-005C84?style=flat-square&logo=mysql&logoColor=white)
![Stripe](https://img.shields.io/badge/Stripe-635BFF?style=flat-square&logo=stripe&logoColor=white)

[Descripción](#descripción) · [Stack](#stack) · [Cómo correrlo](#cómo-correrlo) · [Antes de cada commit](#antes-de-cada-commit) · [Producción](#producción) · [Licencia](#licencia)

</div>

---

## Descripción

**Hikari** es el e-commerce de una marca de velas artesanales: aromáticas, minimalistas, para meditación y de edición limitada. Cada vela se elabora a mano y se empaca con detalle para dar una experiencia premium, desde el diseño del producto hasta la entrega.

Instagram: [@hikari.candlesandco](https://www.instagram.com/hikari.candlesandco/?hl=es-la)

### Funcionalidades

- **Catálogo** por categorías, aromas, colores y tamaños, con existencias por local.
- **Carrito y pago** con Stripe Checkout, confirmación de pedido y seguimiento por folio.
- **Solicitud de factura** desde la tienda.
- **Panel de administración** en Filament: productos, pedidos, clientes, locales, movimientos de inventario, facturas y reportes mensuales de ventas.
- **Venta rápida para bazares** desde el panel, sin descontar existencias.
- **Catálogo de Facebook** (`/facebook-catalogo.xml`) y páginas legales (privacidad, términos, envíos y devoluciones).
- **Diseño responsive** con Tailwind CSS, para celular y escritorio.

## Stack

| Capa | Tecnología |
|---|---|
| Backend | Laravel 12 · PHP 8.2+ |
| Frontend | React + Inertia.js · Tailwind CSS · Headless UI · Vite |
| Autenticación | Laravel Breeze · Sanctum |
| Panel | Filament 5 |
| Base de datos | MySQL (sesiones, cola y caché en BD) |
| Pagos | Stripe (`stripe-php`) |
| Extras | Códigos QR (chillerlan) · Exportación a Excel/CSV (OpenSpout) |
| Hosting | Neubox (hosting compartido, sin SSH) |

## Cómo correrlo

Requisitos: PHP 8.2+ **con la extensión `intl`** (Filament la necesita), Composer, Node y MySQL.

```bash
git clone https://github.com/Jorge097/Hikari.git
cd Hikari
composer install
npm install
cp .env.example .env          # configura DB_* (MySQL) y STRIPE_*
php artisan key:generate
php artisan migrate --seed
composer run dev
```

`composer run dev` levanta a la vez el servidor, la cola, los logs y Vite. Abre `http://127.0.0.1:8000`.

### Comandos

| Comando | Para qué |
|---|---|
| `composer run dev` | Levantar servidor, cola, logs y Vite |
| `php artisan test` | Correr las pruebas |
| `vendor/bin/pint` | Dar formato al código PHP |
| `npm run build` | Compilar los assets para producción |

## Antes de cada commit

Todo commit pasa primero por estas tres revisiones. Si alguna falla, no se hace el commit.

```bash
vendor/bin/pint --test   # formato
php artisan test         # pruebas
npm run build            # compilación
```

## Producción

El sitio vive en un hosting compartido de Neubox sin SSH ni terminal: los comandos de Artisan corren por Cron Jobs y los archivos se suben por el Administrador de archivos o FTP. El paso a paso está en [`docs/deploy-produccion.md`](docs/deploy-produccion.md) y [`docs/fase-6-deploy.md`](docs/fase-6-deploy.md).

---

## Licencia

© 2025–2026 Jorge Silva. Todos los derechos reservados.
Este proyecto no puede ser usado, modificado ni vendido sin autorización del autor.

**Contacto:** Jorge Silva · jorge.silva-10@outlook.com · [github.com/Jorge097/Hikari](https://github.com/Jorge097/Hikari)
