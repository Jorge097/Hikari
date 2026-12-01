<x-mail::message>
# Nuevo pedido {{ $order->folio }}

Entró un pedido pagado en la tienda en línea.

**{{ $delivery }}**
@if ($order->pickupBranch)
<br>{{ $order->pickupBranch->host_business ? $order->pickupBranch->host_business.' · ' : '' }}{{ $order->pickupBranch->fullAddress() }}
@endif

<x-mail::table>
| Vela | Aroma / tamaño | Cant. | Importe |
|:-----|:---------------|:-----:|--------:|
@foreach ($order->items as $item)
| {{ $item->product_name }} | {{ collect([$item->scent, $item->size, $item->option])->filter()->join(' · ') ?: '—' }} | {{ $item->quantity }} | {{ $money($item->total_cents) }} |
@endforeach
</x-mail::table>

| | |
|:--|--:|
| Envío | {{ $money($order->shipping_cents) }} |
| **Total pagado** | **{{ $money($order->total_cents) }}** |

| Cliente | |
|:--|:--|
| Nombre | @md($order->customer?->name) |
| WhatsApp | @md($order->shipping_phone ?: $order->customer?->phone) |
| Correo | @md($order->customer?->email) |
@if ($order->delivery_method?->needsAddress() && $order->shipping_address)
| Dirección | @md(collect([$order->shipping_name, $order->shipping_address, $order->shipping_city, $order->shipping_state, $order->shipping_postal_code ? 'C.P. '.$order->shipping_postal_code : null])->filter()->join(', ')) |
@endif
@if ($order->required_date)
| Fecha requerida | {{ $order->required_date->format('d/m/Y') }} |
@endif

@if (filled($order->notes))
**Notas del cliente:** @md($order->notes)
@endif

<x-mail::button :url="$panelUrl">
Ver pedido en el panel
</x-mail::button>
</x-mail::message>
