<?php

namespace App\Mail;

use App\Enums\DeliveryMethod;
use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

// Aviso a Hikari: pedido web pagado, con todo lo necesario para surtirlo
class NewOrderAlert extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order, public string $panelUrl)
    {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        $this->order->loadMissing('pickupBranch');

        return new Envelope(subject: "Nuevo pedido {$this->order->folio} · {$this->deliveryLabel()}");
    }

    public function content(): Content
    {
        $this->order->loadMissing('items', 'customer', 'pickupBranch');

        return new Content(
            markdown: 'emails.orders.new-order',
            with: [
                'delivery' => $this->deliveryLabel(),
                'money' => fn (int $cents) => '$'.number_format($cents / 100, 2).' '.$this->order->currency,
            ],
        );
    }

    private function deliveryLabel(): string
    {
        $branch = $this->order->pickupBranch;

        return match ($this->order->delivery_method) {
            DeliveryMethod::Recoger => $branch ? "Recoge en {$branch->name}" : 'Recoger en local',
            DeliveryMethod::Domicilio => 'Envío a domicilio (La Laguna)',
            DeliveryMethod::Nacional => 'Envío nacional',
            default => 'Entrega por coordinar',
        };
    }
}
