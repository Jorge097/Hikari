<?php

namespace App\Services;

use App\Enums\OrderOrigin;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Models\Customer;
use App\Models\Order;
use App\Models\SalesEvent;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Venta de mostrador en bazares: se cobra y se entrega al momento, sin envío ni existencias
class QuickSaleService
{
    public const WALK_IN_CUSTOMER = 'Venta de mostrador';

    public function __construct(private CheckoutService $checkout) {}

    public function open(string $name, ?User $user = null): SalesEvent
    {
        if (SalesEvent::open()->exists()) {
            throw ValidationException::withMessages(['event' => 'Ya hay un evento abierto. Ciérralo antes de abrir otro.']);
        }

        return SalesEvent::create(['name' => $name, 'opened_at' => now(), 'opened_by' => $user?->id]);
    }

    public function close(SalesEvent $event): SalesEvent
    {
        $event->update(['closed_at' => now()]);

        return $event;
    }

    /**
     * @param  array<int, array{product_id:int, scent:string, size:?string, quantity:int}>  $items
     */
    public function sell(SalesEvent $event, array $items, PaymentMethod $method, ?string $reference = null): Order
    {
        if (! $event->isOpen()) {
            throw ValidationException::withMessages(['event' => 'Este evento ya está cerrado.']);
        }

        if ($items === []) {
            throw ValidationException::withMessages(['items' => 'Agrega al menos una vela.']);
        }

        if (! in_array($method, PaymentMethod::manual(), true)) {
            throw ValidationException::withMessages(['method' => 'Método de pago no válido.']);
        }

        $lines = $this->checkout->resolveItems($items);

        return DB::transaction(function () use ($event, $lines, $method, $reference) {
            $customer = Customer::firstOrCreate(['name' => self::WALK_IN_CUSTOMER, 'email' => null]);
            $now = now();

            $order = $customer->orders()->create([
                'sales_event_id' => $event->id,
                'origin' => OrderOrigin::Bazar,
                'status' => OrderStatus::Entregado,
                'currency' => 'MXN',
                'notes' => $event->name,
            ]);
            $order->forceFill(['paid_at' => $now])->saveQuietly();

            $order->items()->createMany($lines);
            $order->recalculateTotals();

            $order->payments()->create([
                'method' => $method,
                'status' => PaymentStatus::Completado,
                'amount_cents' => $order->total_cents,
                'reference' => $reference ?: null,
                'paid_at' => $now,
            ]);

            return $order->refresh();
        });
    }

    // Corrige una venta mal capturada mientras el evento sigue abierto
    public function void(Order $order): void
    {
        if ($order->origin !== OrderOrigin::Bazar || ! $order->salesEvent?->isOpen() || $order->status === OrderStatus::Cancelado) {
            throw ValidationException::withMessages(['order' => 'Solo se pueden anular ventas del evento abierto.']);
        }

        DB::transaction(function () use ($order) {
            $order->payments()->update(['status' => PaymentStatus::Fallido]);
            $order->forceFill(['status' => OrderStatus::Cancelado, 'paid_at' => null]);
            $order->saveAsSystem();
        });
    }

    /**
     * Resumen del evento: ventas, totales por método y piezas vendidas.
     *
     * @return array{sales:int, total_cents:int, pieces:int, by_method:Collection, items:Collection, voided:int}
     */
    public function summary(SalesEvent $event): array
    {
        $orders = $event->orders()->with(['items', 'payments'])->get();
        $valid = $orders->where('status', '!=', OrderStatus::Cancelado);
        $lines = $valid->flatMap->items;

        $payments = $valid->flatMap->payments
            ->where('type', PaymentType::Pago)
            ->where('status', PaymentStatus::Completado);

        return [
            'sales' => $valid->count(),
            'voided' => $orders->count() - $valid->count(),
            'total_cents' => (int) $valid->sum('total_cents'),
            'pieces' => (int) $lines->sum('quantity'),
            'by_method' => $payments->groupBy(fn ($p) => $p->method->getLabel())
                ->map(fn ($group) => ['count' => $group->count(), 'cents' => (int) $group->sum('amount_cents')])
                ->sortKeys(),
            'items' => $lines->groupBy(fn ($line) => implode(' · ', array_filter([$line->product_name, $line->scent, $line->size, $line->option])))
                ->map(fn ($group) => ['quantity' => (int) $group->sum('quantity'), 'cents' => (int) $group->sum('total_cents')])
                ->sortByDesc('quantity'),
        ];
    }
}
