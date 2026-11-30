<x-mail::message>
# Pedido fuera de La Laguna

El pedido **{{ $order->folio }}** es para envío nacional. Quedó **pendiente y sin cobrar**: cotiza el envío en envia.com y contacta al cliente para el pago.

| | |
|:--|--:|
| Cliente | {{ $order->shipping_name }} |
| WhatsApp | {{ $order->shipping_phone }} |
| Destino | {{ collect([$order->shipping_city, $order->shipping_state, $order->shipping_postal_code ? 'C.P. '.$order->shipping_postal_code : null])->filter()->join(', ') }} |
| Productos | ${{ number_format($order->subtotal_cents / 100, 2) }} MXN |

Cuando tengas el costo, captúralo en el pedido (Costo de envío) y registra el pago.

<x-mail::button :url="$panelUrl">
Ver pedido
</x-mail::button>
</x-mail::message>
