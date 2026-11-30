<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

// Aviso a Hikari: pedido fuera de La Laguna, falta cotizar el envío y cobrar
class OrderNeedsShippingQuote extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order, public string $panelUrl) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Pedido {$this->order->folio} fuera de La Laguna: cotizar envío");
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.orders.shipping-quote');
    }
}
