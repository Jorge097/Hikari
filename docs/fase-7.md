# Fase 7 — Bloqueantes y venta rápida

Hecha el 26-nov-2026, solo en local (sin push ni deploy).

## Cambios

| Punto | Qué cambió |
|---|---|
| 7.1 Envío en $0 | Sin `HIKARI_SHIPPING_NATIONAL_CENTS` el checkout solo acepta entrega local y ofrece cotizar por WhatsApp. El servidor rechaza `nacional`. |
| 7.4 Estados | Nuevos: `anticipo_pagado`, `en_produccion`, `listo_para_recoger`. El panel solo ofrece las transiciones permitidas; `enviado` exige pago completo y guía; `cancelado` y `reembolsado` son finales. Un pago parcial marca anticipo. |
| Reembolsos de Stripe | El webhook escucha `refund.created`, `refund.updated` y `refund.failed`. Cada `re_…` es un pago tipo reembolso; uno total deja el pedido en Reembolsado. |
| Folios demo | `DemoSalesSeeder` crea del más antiguo al más reciente. |
| 7.7 Teléfonos | Desde `HIKARI_WHATSAPP_SALES` (ya estaba). |
| Seeder, títulos, SQLite | Ya estaban (commit aee146f). |
| Correo de facturación | `HIKARI_BILLING_EMAIL`: aparece en términos y es la respuesta de los correos de factura. |
| **Venta rápida** | Página del panel para bazares (ver abajo). |

Pendiente de Fase 11: un pedido personalizado no pasa a producción sin aprobación registrada (hoy se exige el anticipo).

## Venta rápida (bazares)

Panel → **Venta rápida** (solo administradores).

1. **Abrir evento** con un nombre ("Bazar Navidad 2 y 3 dic"). Solo un evento abierto a la vez.
2. Tocar una vela, elegir aroma (y tamaño en Luminaria Imperial) y agregar. El aroma se recuerda para la siguiente.
3. Elegir **Efectivo, Terminal o Transferencia** y tocar **Cobrado**. Con terminal: cobrar en la terminal el total que muestra el iPad; la autorización es opcional.
4. **Anular** corrige una venta mal capturada mientras el evento sigue abierto.
5. **Cerrar evento** muestra el resumen: total, ventas, piezas, total por forma de pago y piezas por vela. Se puede imprimir y consultar después.

Reglas: precio siempre del catálogo; sin envío; la venta queda **pagada y entregada**, origen **Bazar**, entra al reporte mensual y **no descuenta existencias** (todo sale del taller, que no es ubicación de inventario).

## Migraciones

`2026_11_26_000001_create_sales_events_table`: solo agrega `sales_events` y `orders.sales_event_id` (nullable). Respaldo previo de la base local en `~/hikari-backups/`.

## Variables nuevas de `.env`

```
HIKARI_BILLING_EMAIL=          # dudas de facturación
```

Valores decididos para producción: contacto y acceso al panel `hikari@hikaricandlesandco.com`; facturación también `hikari@hikaricandlesandco.com` (decisión del 29-nov: un solo correo; facturas a mano en el portal del SAT); reporte mensual solo a Charlotte (`HIKARI_REPORT_EMAILS=hikari@hikaricandlesandco.com`); responsable con su nombre completo y ubicación "Torreón, Coahuila, México".

En Stripe (webhook live) agregar los eventos `refund.created`, `refund.updated` y `refund.failed` (`docs/fase-6-deploy.md`).

## Pruebas

`php artisan test`: 168 pruebas en verde. Nuevas: `OrderStatusTest`, `QuickSaleTest`, reembolsos en `StripeWebhookTest`, folios en `DemoSalesSeederTest`.

`npm run build` compila sin errores; `npm audit --omit=dev`: 0 vulnerabilidades.
