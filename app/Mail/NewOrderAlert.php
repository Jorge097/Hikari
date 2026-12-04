<?php

namespace App\Mail;

use App\Enums\DeliveryMethod;
use App\Models\Order;
use App\Models\Stock;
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
                'toBring' => $this->itemsToBring(),
                'money' => fn (int $cents) => '$'.number_format($cents / 100, 2).' '.$this->order->currency,
            ],
        );
    }

    // Partidas sin existencia suficiente en el local donde recogen (ids)
    private function itemsToBring(): array
    {
        $branchId = $this->order->pickup_branch_id;

        if ($this->order->delivery_method !== DeliveryMethod::Recoger || ! $branchId) {
            return [];
        }

        $this->order->loadMissing('items.product');

        return $this->order->items
            ->filter(fn ($item) => $item->product?->tracks_stock)
            ->reject(fn ($item) => Stock::query()
                ->where('branch_id', $branchId)
                ->where('product_id', $item->product_id)
                ->where('option', (string) $item->option)
                ->whereHas('scent', fn ($scent) => $scent->where('name', $item->scent))
                ->where('quantity', '>=', $item->quantity)
                ->exists())
            ->pluck('id')
            ->all();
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
