<?php

namespace App\Mail;

use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

// Aviso a Hikari: un cliente pidió factura (sin RFC en el correo)
class InvoiceRequested extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Invoice $invoice, public string $panelUrl) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Solicitud de factura del pedido {$this->invoice->order->folio}");
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.invoices.requested');
    }
}
