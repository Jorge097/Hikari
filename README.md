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

- **Gestión de temporadas:** las velas de temporada se activan y desactivan desde el panel.
- **Catálogo interactivo** por categorías, aromas, colores y tamaños, con carrusel de destacados y disponibilidad por local.
- **Inventario por local y por color:** existencias por producto, aroma, color y sucursal, con historial de movimientos.
- **Carrito y pago con Stripe Checkout:** confirmación del pedido, seguimiento por folio y correo al cliente y a Hikari por cada pedido pagado.
- **Entrega:** recoger en el local más cercano según el código postal (con 2 días hábiles mínimo), envío a domicilio en La Laguna por $50, y envíos nacionales coordinados por WhatsApp.
- **Facturas:** el cliente la pide desde la tienda, a Hikari le llega un aviso y la marca como emitida en el panel.
- **Panel de administración en Filament:** productos, categorías, aromas, colores, tamaños, pedidos (con filtro por local y tipo de entrega), clientes, locales, inventario, facturas y reportes mensuales de ventas.
- **Tablero de ventas:** resumen, gráfica de ventas, velas más vendidas, comisiones de Stripe y últimos pedidos.
- **Venta rápida para bazares** desde el panel, y **códigos QR** de la tienda.
- **Catálogo de Facebook** (`/facebook-catalogo.xml`) y páginas legales (privacidad, términos, envíos y devoluciones).
- **Seguridad:** sin registro público (solo se entra al panel), webhook de Stripe firmado, límite de pedidos por IP y datos del cliente escapados en los correos.
- **Diseño responsive** con Tailwind CSS, para celular y escritorio.

## Stack

### Backend

Encargado de la seguridad, el manejo de datos y las reglas de negocio.

- **Framework:** ![Laravel](https://img.shields.io/badge/Laravel-FF2D20?style=flat-square&logo=laravel&logoColor=white) (v12)
- **Lenguaje:** ![PHP](https://img.shields.io/badge/PHP-777BB4?style=flat-square&logo=php&logoColor=white) (v8.2+)
- **Puente:** ![Inertia.js](https://img.shields.io/badge/Inertia.js-9553E9?style=flat-square&logo=inertia&logoColor=white) (adaptador del lado del servidor)
- **Autenticación:** ![Filament](https://img.shields.io/badge/Filament-FDAE4B?style=flat-square) (login solo del panel; la tienda no tiene registro)

### Frontend

SPA (Single Page Application) reactiva y optimizada.

- **Librería:** ![React](https://img.shields.io/badge/React-20232A?style=flat-square&logo=react&logoColor=61DAFB)
- **Componentes:** ![Headless UI](https://img.shields.io/badge/Headless_UI-66E3FF?style=flat-square&logo=headlessui&logoColor=black)
- **Estilos:** ![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-06B6D4?style=flat-square&logo=tailwindcss&logoColor=white)
- **Compilador:** ![Vite](https://img.shields.io/badge/Vite-646CFF?style=flat-square&logo=vite&logoColor=white)

### Panel de administración

Gestión de productos, pedidos, sucursales y stock.

- **Panel:** ![Filament](https://img.shields.io/badge/Filament-FDAE4B?style=flat-square) (v5)
- **Extras:** ![chillerlan QR](https://img.shields.io/badge/chillerlan_QR-000000?style=flat-square) ![OpenSpout](https://img.shields.io/badge/OpenSpout-2E7D32?style=flat-square) (códigos QR y exportación a Excel/CSV)

### Base de datos

Datos del negocio, más sesiones, cola y caché en la misma base.

- **Motor:** ![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=flat-square&logo=mysql&logoColor=white)
- **ORM:** Eloquent (modelos y relaciones).

### Pagos y hosting

Cobro en línea y servidor de producción.

- **Pagos:** ![Stripe](https://img.shields.io/badge/Stripe-635BFF?style=flat-square&logo=stripe&logoColor=white) (`stripe-php`)
- **Hosting:** ![Neubox](https://img.shields.io/badge/Neubox-0055A5?style=flat-square) (hosting compartido, sin SSH)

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
