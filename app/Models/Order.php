<?php

namespace App\Models;

use App\Enums\DeliveryMethod;
use App\Enums\InvoiceStatus;
use App\Enums\OrderOrigin;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Exceptions\InvalidOrderTransition;
use App\Filament\Admin\Resources\Orders\OrderResource;
use App\Mail\NewOrderAlert;
use App\Mail\OrderConfirmation;
use App\Services\FolioGenerator;
use App\Services\OrderTotals;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Mail;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id', 'sales_event_id', 'origin', 'status', 'currency', 'exchange_rate',
        'shipping_cents', 'delivery_method', 'pickup_branch_id',
        'shipping_name', 'shipping_phone', 'shipping_address', 'shipping_city',
        'shipping_state', 'shipping_postal_code', 'carrier', 'tracking_number', 'tracking_url',
        'required_date', 'notes', 'privacy_accepted_at', 'privacy_version',
    ];

    // No es columna: salta las reglas en cambios automáticos
    protected bool $systemTransition = false;

    protected $attributes = [
        'origin' => 'web',
        'status' => 'pendiente',
        'currency' => 'MXN',
        'shipping_cents' => 0,
    ];

    protected function casts(): array
    {
        return [
            'origin' => OrderOrigin::class,
            'status' => OrderStatus::class,
            'delivery_method' => DeliveryMethod::class,
            'exchange_rate' => 'decimal:6',
            'tax_rate' => 'decimal:4',
            'prices_include_tax' => 'boolean',
            'privacy_accepted_at' => 'datetime',
            'subtotal_cents' => 'integer',
            'shipping_cents' => 'integer',
            'tax_cents' => 'integer',
            'total_cents' => 'integer',
            'required_date' => 'date',
            'paid_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'confirmation_sent_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            // Folio y reglas fiscales vigentes al crear
            $order->folio ??= FolioGenerator::next();
            $order->tax_rate ??= config('hikari.tax_rate');
            $order->prices_include_tax ??= config('hikari.prices_include_tax');
        });

        static::saving(function (Order $order) {
            // Sin tipo de cambio en MXN
            if ($order->currency === 'MXN') {
                $order->exchange_rate = null;
            }

            // Cambios manuales solo por las transiciones permitidas
            if ($order->exists && $order->isDirty('status') && ! $order->systemTransition) {
                $from = OrderStatus::from($order->getRawOriginal('status'));

                if ($error = $order->transitionError($from, $order->status)) {
                    throw new InvalidOrderTransition($error);
                }
            }

            // Fecha de cada cambio de estado
            if ($order->isDirty('status')) {
                $field = match ($order->status) {
                    OrderStatus::Enviado => 'shipped_at',
                    OrderStatus::Entregado => 'delivered_at',
                    OrderStatus::Cancelado => 'cancelled_at',
                    default => null,
                };

                if ($field && ! $order->{$field}) {
                    $order->{$field} = now();
                }
            }
        });
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function pickupBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'pickup_branch_id')->withTrashed();
    }

    public function salesEvent(): BelongsTo
    {
        return $this->belongsTo(SalesEvent::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    // Factura de ingreso vigente o en trámite
    public function activeInvoice(): ?Invoice
    {
        return $this->invoices
            ->where('type', 'I')
            ->whereIn('status', InvoiceStatus::active())
            ->sortByDesc('id')
            ->first();
    }

    // Total reembolsado en centavos
    public function refundedCents(): int
    {
        return (int) $this->payments()
            ->where('status', PaymentStatus::Completado)
            ->where('type', PaymentType::Reembolso)
            ->sum('amount_cents');
    }

    // Cobrado menos reembolsado, en centavos
    public function netPaidCents(): int
    {
        $paid = (int) $this->payments()
            ->where('status', PaymentStatus::Completado)
            ->where('type', PaymentType::Pago)
            ->sum('amount_cents');

        return $paid - $this->refundedCents();
    }

    public function isFullyPaid(): bool
    {
        return $this->total_cents > 0 && $this->netPaidCents() >= $this->total_cents;
    }

    // Lo que falta por cobrar (entregas a crédito por WhatsApp)
    public function balanceCents(): int
    {
        return max(0, $this->total_cents - $this->netPaidCents());
    }

    // Entregados o en camino sin pago completo
    public function scopeToCollect(Builder $query): Builder
    {
        return $query->whereNull('paid_at')
            ->whereIn('status', [OrderStatus::EnProduccion, OrderStatus::ListoParaRecoger, OrderStatus::Entregado]);
    }

    /** @return list<OrderStatus> Cambios manuales permitidos desde el estado actual */
    public function allowedTransitions(): array
    {
        $credit = $this->origin === OrderOrigin::Whatsapp ? $this->status->creditTransitions() : [];

        return array_values(array_unique([...$this->status->transitions(), ...$credit], SORT_REGULAR));
    }

    // Motivo por el que no se permite el cambio, o null
    public function transitionError(OrderStatus $from, OrderStatus $to, ?string $trackingNumber = null): ?string
    {
        $credit = $this->origin === OrderOrigin::Whatsapp && in_array($to, $from->creditTransitions(), true);

        if (! $from->canTransitionTo($to) && ! $credit) {
            return "No se puede pasar de «{$from->getLabel()}» a «{$to->getLabel()}».";
        }

        if ($to === $from) {
            return null;
        }

        if ($to === OrderStatus::AnticipoPagado && $this->netPaidCents() <= 0) {
            return 'Registra primero el pago del anticipo.';
        }

        if (in_array($to, [OrderStatus::Pagado, OrderStatus::Enviado], true) && ! $this->isFullyPaid()) {
            return "Para marcarlo como «{$to->getLabel()}» el pedido debe estar pagado completo.";
        }

        if ($to === OrderStatus::Enviado && blank($trackingNumber ?? $this->tracking_number)) {
            return 'Captura el número de guía antes de marcarlo como enviado.';
        }

        // Fase 11: personalizado además requiere aprobación registrada
        return null;
    }

    // Cambios automáticos por pagos o Stripe, fuera de las reglas manuales
    public function saveAsSystem(): void
    {
        $this->systemTransition = true;

        try {
            $this->save();
        } finally {
            $this->systemTransition = false;
        }
    }

    // Recalcula el desglose desde las partidas
    public function recalculateTotals(): void
    {
        $items = $this->items()->get(['quantity', 'unit_price_cents'])->toArray();

        $this->forceFill(OrderTotals::calculate(
            $items,
            (int) $this->shipping_cents,
            (float) $this->tax_rate,
            (bool) $this->prices_include_tax,
        ))->save();
    }

    // Ajusta estado y paid_at según los pagos completados
    public function syncPaymentStatus(): void
    {
        $completed = $this->payments()
            ->where('status', PaymentStatus::Completado)
            ->get(['type', 'amount_cents', 'paid_at']);

        $paid = $completed->where('type', PaymentType::Pago);
        $refunded = $completed->where('type', PaymentType::Reembolso)->sum('amount_cents');
        $net = $paid->sum('amount_cents') - $refunded;

        $justPaid = false;
        $unpaid = [OrderStatus::Pendiente, OrderStatus::AnticipoPagado];

        if (in_array($this->status, $unpaid, true) && $this->total_cents > 0 && $net >= $this->total_cents) {
            $this->status = OrderStatus::Pagado;
            $this->paid_at = $paid->max('paid_at') ?? now();
            $justPaid = true;
        } elseif ($this->status === OrderStatus::Pendiente && $refunded === 0 && $net > 0) {
            // Pago parcial: anticipo
            $this->status = OrderStatus::AnticipoPagado;
        } elseif ($refunded > 0 && $net <= 0 && $this->status !== OrderStatus::Cancelado) {
            $this->status = OrderStatus::Reembolsado;
        } elseif (in_array($this->status, [OrderStatus::Pagado, OrderStatus::AnticipoPagado], true) && $refunded === 0 && $net < $this->total_cents) {
            // Pago corregido o borrado
            $this->status = $net > 0 ? OrderStatus::AnticipoPagado : OrderStatus::Pendiente;
            $this->paid_at = null;
        } elseif (! $this->paid_at && ! $this->status->isClosed() && $this->total_cents > 0 && $net >= $this->total_cents) {
            // Entrega a crédito ya liquidada: entra al reporte del mes en que se cobró
            $this->paid_at = $paid->max('paid_at') ?? now();
        }

        $this->saveAsSystem();

        if ($justPaid) {
            $this->sendConfirmation();
            $this->alertNewOrder();
        }
    }

    // Aviso a Hikari de un pedido web pagado (los del panel ya los conoce)
    public function alertNewOrder(): void
    {
        $to = config('hikari.order_alert_emails');

        if ($this->origin !== OrderOrigin::Web || ! $to) {
            return;
        }

        Mail::to($to)->queue(new NewOrderAlert($this, OrderResource::getUrl('view', ['record' => $this], panel: 'admin')));
    }

    // Correo de confirmación, una sola vez por pedido
    public function sendConfirmation(): void
    {
        $email = $this->customer?->email;

        if (! $email || $this->confirmation_sent_at) {
            return;
        }

        Mail::to($email)->queue(new OrderConfirmation($this));

        $this->forceFill(['confirmation_sent_at' => now()])->saveQuietly();
    }
}
