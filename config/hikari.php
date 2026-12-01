<?php

return [

    // Tasa de IVA
    'tax_rate' => (float) env('HIKARI_TAX_RATE', 0.16),

    // true: los precios del catálogo ya incluyen IVA
    'prices_include_tax' => (bool) env('HIKARI_PRICES_INCLUDE_TAX', true),

    // Tarifas de envío en centavos (0 = se cotiza por WhatsApp, no se cobra en línea)
    'shipping_national_cents' => (int) env('HIKARI_SHIPPING_NATIONAL_CENTS', 0),
    'shipping_local_cents' => (int) env('HIKARI_SHIPPING_LOCAL_CENTS', 0),

    // CP del domicilio local (Torreón, Gómez Palacio y Lerdo); fuera de estos, envío nacional
    'local_postal_codes' => env('HIKARI_LOCAL_POSTAL_CODES', '27000-27439,35000-35199'),

    // Envío gratis desde este subtotal (0 = nunca)
    'free_shipping_from_cents' => (int) env('HIKARI_FREE_SHIPPING_FROM_CENTS', 250000),

    // Destinatarios del reporte mensual (separados por coma)
    'report_emails' => array_filter(array_map('trim', explode(',', (string) env('HIKARI_REPORT_EMAILS', '')))),

    // Aviso de cada pedido web pagado (por defecto, el correo de Hikari)
    'order_alert_emails' => array_filter(array_map('trim', explode(',', (string) (env('HIKARI_ORDER_ALERT_EMAILS') ?: env('HIKARI_PRIVACY_EMAIL'))))),

    // Dudas de facturación (respuesta de los correos de factura y términos)
    'billing_email' => env('HIKARI_BILLING_EMAIL'),

    // Datos del responsable para el aviso de privacidad (completar en .env)
    'privacy' => [
        // Cambiarla al editar el aviso: queda registrada en cada pedido
        'version' => '2026-11-28',
        // Nombre legal (persona física o moral), no solo la marca
        'responsible' => env('HIKARI_PRIVACY_RESPONSIBLE'),
        'address' => env('HIKARI_PRIVACY_ADDRESS'),
        'email' => env('HIKARI_PRIVACY_EMAIL'),
        'phone' => env('HIKARI_PRIVACY_PHONE', env('HIKARI_WHATSAPP_SALES')),
    ],

    // Teléfonos: ventas (público) y alertas internas no se mezclan
    'whatsapp' => [
        'sales' => env('HIKARI_WHATSAPP_SALES'),
        'alert_to' => array_filter(array_map('trim', explode(',', (string) env('HIKARI_WHATSAPP_ALERT_TO', '')))),
    ],

    // Cambiarla al editar términos o políticas
    'terms_version' => '2026-11-28',

    // Días hábiles de elaboración (texto público y fecha estimada)
    'production_days' => [
        'standard' => [1, 3],
        'custom' => [5, 7],
    ],

    // CFDI 4.0; claves SAT pendientes de confirmar con el contador
    'invoicing' => [
        'serie' => env('HIKARI_CFDI_SERIE', 'HK'),
        'expedition_place' => env('HIKARI_CFDI_EXPEDITION_PLACE'),
        'product_code' => env('HIKARI_CFDI_PRODUCT_CODE', '01010101'),
        'shipping_product_code' => env('HIKARI_CFDI_SHIPPING_CODE', '78102203'),
        'unit_code' => 'H87', // Pieza
        'shipping_unit_code' => 'E48', // Unidad de servicio
    ],

    // Hosting compartido sin worker: el scheduler procesa la cola cada minuto
    'queue_via_scheduler' => (bool) env('HIKARI_QUEUE_VIA_SCHEDULER', false),

    // Folio: HK-001, HK-002... HK-1000
    'folio_prefix' => 'HK-',
    'folio_padding' => 3,

];
