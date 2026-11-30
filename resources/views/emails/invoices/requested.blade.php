<x-mail::message>
# Nueva solicitud de factura

Un cliente pidió factura del pedido **{{ $invoice->order->folio }}**.

| | |
|:--|--:|
| Receptor | {{ $invoice->receiver_name }} |
| Total | ${{ number_format($invoice->total_cents / 100, 2) }} MXN |

Los datos fiscales están en el panel. Al emitirla en el portal del SAT, márcala como emitida.

<x-mail::button :url="$panelUrl">
Ver solicitud
</x-mail::button>
</x-mail::message>
